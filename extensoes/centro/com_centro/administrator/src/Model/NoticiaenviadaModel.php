<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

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
 * com os campos preenchidos; "Descartar" guarda o motivo da lista (RN-30, RN-39).
 */
final class NoticiaenviadaModel extends BaseDatabaseModel
{
    public function item(int $id): ?object
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select('n.*')
            ->select(['k.title AS categoria', 'e.title AS edicao', 'o.nome AS motivo', 'g.nome AS cargo'])
            ->select('u.nome AS unidade')
            ->from($banco->quoteName(Enviadas::TABELA, 'n'))
            ->join('LEFT', $banco->quoteName('#__categories', 'k'), 'k.id = n.categoria_id')
            ->join('LEFT', $banco->quoteName('#__content', 'e'), 'e.id = n.edicao_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = n.motivo_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'g'), 'g.id = n.cargo_id')
            ->join('LEFT', $banco->quoteName('#__centro_unidades', 'u'), 'u.id = n.unidade_id')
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
            'catid' => (int) $item->categoria_id,
            'articletext' => $this->paragrafos((string) $item->texto),
            'state' => 0,
            'language' => '*',
            'created_by_alias' => (string) $item->nome,
            'images' => $this->imagens($item),
            // O plugin de campos grava estes valores ao salvar pelo painel.
            'com_fields' => [
                'edicao-conecta' => (string) ($item->edicao_id ?? ''),
                'autorizacao-imagem' => (string) $item->autorizacao,
                'categoria-sugerida' => (string) ($item->categoria ?? ''),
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
        ];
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
