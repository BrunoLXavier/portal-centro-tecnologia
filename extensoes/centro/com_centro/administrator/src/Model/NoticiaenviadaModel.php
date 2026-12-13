<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\ExtrasDaNoticia;
use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla as Enviadas;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Tela 31: uma notícia enviada. "Transformar em notícia" cria o artigo no estágio inicial do fluxo (Em revisão),
 * com os campos preenchidos, inclusive seção, mais fotos e botão (RN-44); "Descartar" guarda o motivo da lista
 * (RN-30, RN-39).
 */
final class NoticiaenviadaModel extends BaseDatabaseModel
{
    public function item(int $id): ?object
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('n.*')
            ->select(['k.title AS categoria', 'e.title AS edicao', 'o.nome AS motivo', 'g.nome AS cargo'])
            ->select(['COALESCE(u.nome, n.unidade_nome) AS unidade', 's.nome AS secao'])
            ->from($banco->quoteName(Enviadas::TABELA, 'n'))
            ->join('LEFT', $banco->quoteName('#__categories', 'k'), 'k.id = n.categoria_id')
            ->join('LEFT', $banco->quoteName('#__content', 'e'), 'e.id = n.edicao_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = n.motivo_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'g'), 'g.id = n.cargo_id')
            ->join('LEFT', $banco->quoteName('#__centro_unidades', 'u'), 'u.id = n.unidade_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 's'), 's.id = n.secao_id')
            ->where('n.id = :id')
            ->bind(':id', $id, ParameterType::INTEGER);
        $item = $banco->setQuery($consulta)->loadObject();

        return is_object($item) ? $item : null;
    }

    /** @return int o ID do artigo criado */
    public function transformar(int $id): int
    {
        $item = $this->recebida($id);
        $conteudo = Factory::getApplication()->bootComponent('com_content');
        $artigos = $conteudo instanceof MVCFactoryServiceInterface
            ? $conteudo->getMVCFactory()->createModel('Article', 'Administrator', ['ignore_request' => true])
            : null;
        if (!$artigos instanceof AdminModel) {
            throw new RuntimeException('Modelo de artigos não encontrado.');
        }
        $dados = [
            'id' => 0,
            'title' => (string) $item->titulo,
            // Sem categoria sugerida (achado 84), o artigo nasce em Notícias e a administração escolhe a certa.
            'catid' => (int) $item->categoria_id > 0 ? (int) $item->categoria_id : $this->categoriaNoticias(),
            'articletext' => $this->paragrafos((string) $item->texto),
            'state' => 0,
            'language' => '*',
            'created_by_alias' => (string) $item->nome,
            'images' => $this->imagens($item),
            // O plugin de campos grava estes valores ao salvar pelo painel.
            'com_fields' => [
                'edicao-conecta' => (string) ($item->edicao_id ?? ''),
                'autorizacao-imagem' => self::autorizacaoDoArtigo($item),
                'categoria-sugerida' => (string) ($item->categoria ?? ''),
                ExtrasDaNoticia::CAMPO_SECAO => (string) ($item->secao_id ?? ''),
                ExtrasDaNoticia::CAMPO_FOTOS => $this->maisFotosDoArtigo(self::maisFotos($item)),
                ExtrasDaNoticia::CAMPO_BOTAO_TEXTO => (string) $item->botao_texto,
                ExtrasDaNoticia::CAMPO_BOTAO_ENDERECO => (string) $item->botao_endereco,
            ],
        ];
        if ((int) $item->conta_id > 0) {
            $dados['created_by'] = (int) $item->conta_id;
        }
        if (!$artigos->save($dados)) {
            throw new RuntimeException((string) $artigos->getError());
        }
        $artigo = (int) $artigos->getState('article.id');
        $this->marcar($id, ['estado' => Enviadas::TRANSFORMADA, 'artigo_id' => $artigo]);

        return $artigo;
    }

    public function descartar(int $id, int $motivo): void
    {
        $this->recebida($id);
        if ($motivo <= 0) {
            throw new RuntimeException('Escolha o motivo do descarte.');
        }
        $this->marcar($id, ['estado' => Enviadas::DESCARTADA, 'motivo_id' => $motivo]);
    }

    private function recebida(int $id): object
    {
        $item = $this->item($id);
        if ($item === null || $item->estado !== Enviadas::RECEBIDA) {
            throw new RuntimeException('Esta notícia enviada já foi tratada ou não existe.');
        }

        return $item;
    }

    /** O texto chega puro; cada linha em branco separa um parágrafo. */
    private function paragrafos(string $texto): string
    {
        $blocos = preg_split('/\R{2,}/', trim($texto)) ?: [];

        return implode('', array_map(
            static fn (string $bloco): string => '<p>' . nl2br(htmlspecialchars(trim($bloco))) . '</p>',
            $blocos
        ));
    }

    /** @return array<string, string> */
    private function imagens(object $item): array
    {
        $foto = (string) $item->foto;
        if ($foto === '') {
            return [];
        }
        $descricao = (string) $item->foto_descricao;

        return [
            'image_intro' => $foto,
            'image_intro_alt' => $descricao,
            'image_fulltext' => $foto,
            'image_fulltext_alt' => $descricao,
            // O mod_articles do Joomla 6.2 acrescenta texto a estes dois e avisa quando faltam.
            'float_intro' => '',
            'float_fulltext' => '',
        ];
    }

    /**
     * "Mais fotos" como a notícia enviada guarda: JSON com foto e descrição de cada uma.
     *
     * @return list<array{foto: string, descricao: string, autorizacao: string}>
     */
    public static function maisFotos(object $item): array
    {
        $fotos = json_decode((string) ($item->mais_fotos ?? ''), true);

        return array_values(array_filter(
            array_map(static fn (mixed $foto): array => [
                'foto' => is_array($foto) ? (string) ($foto['foto'] ?? '') : '',
                'descricao' => is_array($foto) ? (string) ($foto['descricao'] ?? '') : '',
                'autorizacao' => is_array($foto) ? (string) ($foto['autorizacao'] ?? '') : '',
            ], is_array($fotos) ? $fotos : []),
            static fn (array $foto): bool => $foto['foto'] !== ''
        ));
    }

    /**
     * O artigo tem um campo só de autorização: se alguma foto mostra pessoas, vale "autorizada" (achado 86).
     */
    private static function autorizacaoDoArtigo(object $item): string
    {
        $todas = [(string) $item->autorizacao, ...array_column(self::maisFotos($item), 'autorizacao')];
        if (in_array('autorizada', $todas, true)) {
            return 'autorizada';
        }

        return in_array('sem-pessoas', $todas, true) ? 'sem-pessoas' : '';
    }

    private function categoriaNoticias(): int
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('id')
            ->from($banco->quoteName('#__categories'))
            ->where("extension = 'com_content' AND path = 'noticias'");

        return (int) $banco->setQuery($consulta)->loadResult();
    }

    /**
     * As linhas do subformulário "Mais fotos" do artigo, com os filhos pela chave "field<ID>".
     *
     * @param list<array{foto: string, descricao: string}> $fotos
     * @return array<string, array<string, string>>
     */
    private function maisFotosDoArtigo(array $fotos): array
    {
        $chaves = CentroComponent::instancia()->edicoes()->extras()->chavesDosFilhos();
        $linhas = [];
        foreach ($fotos as $posicao => $foto) {
            $linhas['row' . $posicao] = [$chaves['foto'] => $foto['foto'], $chaves['descricao'] => $foto['descricao']];
        }

        return $linhas;
    }

    /** @param array<string, mixed> $campos */
    private function marcar(int $id, array $campos): void
    {
        $linha = (object) (['id' => $id] + $campos);
        $this->getDatabase()->updateObject(Enviadas::TABELA, $linha, 'id');
    }

    /** "04/12, 09:12", no fuso do site. */
    public static function quando(string $instanteUtc): string
    {
        return (string) HTMLHelper::_('date', $instanteUtc, 'd/m, H:i');
    }
}
