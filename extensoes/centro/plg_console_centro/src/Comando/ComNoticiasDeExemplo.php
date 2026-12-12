<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Factory;
use Joomla\Component\Content\Administrator\Model\ArticleModel;
use Joomla\Filesystem\Folder;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Oito notícias fictícias publicadas pelo fluxo "Pautas", metade com foto desenhada (sem pessoas), para conferir
 * que notícias com e sem foto ficam alinhadas (critério 13), e duas edições da Conecta News: a do mês, publicada,
 * e a do mês seguinte, aberta (tarefa 10).
 */
trait ComNoticiasDeExemplo
{
    use ComEdicoesDeExemplo;

    private const PASTA_DAS_FOTOS = 'images/exemplo';

    private const DESTAQUES = [0, 2];

    /** Título, apelido da categoria, dias atrás e paleta da foto (null: sem foto). */
    private const NOTICIAS = [
        ['Dois projetos concluem mudanças de escopo em até quatro dias', 'reconhecimentos', 1, ['#c9d6e6', '#2b3fa6']],
        ['Manutenção predial programada de fim de ano', 'comunicados', 3, null],
        ['Workshop sobre materiais compósitos reúne parceiros', 'eventos', 6, ['#dfe8f2', '#f28c28']],
        ['A pesquisadora que coleciona fibras naturais', 'alem-do-cracha', 9, null],
        ['Novo horário da recepção do 5º andar', 'comunicados', 12, null],
        ['Laboratório recebe equipamento de ensaio de tração', 'eventos', 15, ['#e3e9f1', '#3d5bd9']],
        ['Equipe de simulação conclui gêmeo digital da laminação', 'reconhecimentos', 19, ['#d9e2ee', '#5f7cf0']],
        ['Semana de segurança no trabalho tem programação aberta', 'eventos', 24, null],
    ];

    private function criarNoticiasDeExemplo(): int
    {
        $modelo = $this->modelo('com_content', 'Article');
        if (!$modelo instanceof ArticleModel) {
            throw new RuntimeException('Modelo de artigos não encontrado.');
        }
        // Com o fluxo ligado, salvar artigo carrega o formulário, que no console precisa desta constante.
        if (!\defined('JPATH_COMPONENT')) {
            \define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_content');
        }
        $edicoes = $this->criarEdicoesDeExemplo($modelo);
        foreach (self::NOTICIAS as $posicao => $noticia) {
            $id = $this->criarNoticia($modelo, $posicao, $noticia);
            // A quinta notícia fica para a edição aberta; as mais antigas, sem edição.
            $edicao = match (true) {
                $posicao === 4 => $edicoes['aberta'],
                $posicao < 6 => $edicoes['publicada'],
                default => 0,
            };
            if ($edicao > 0) {
                $this->gravarCampo('edicao-conecta', $id, (string) $edicao);
            }
        }

        return count(self::NOTICIAS);
    }

    /** @param array{string, string, int, ?array{string, string}} $noticia */
    private function criarNoticia(ArticleModel $modelo, int $posicao, array $noticia): int
    {
        [$titulo, $categoria, $diasAtras, $paleta] = $noticia;
        $foto = $paleta === null ? '' : $this->desenharFoto($posicao, $paleta);
        $alt = 'Ilustração fictícia de laboratório';
        $id = $this->salvarArtigo($modelo, [
            'title' => $titulo,
            'catid' => $this->idDaCategoria($categoria),
            'articletext' => '<p>Texto fictício para conferir a página da notícia no protótipo.</p>',
            'publish_up' => Factory::getDate("-{$diasAtras} days 09:00")->toSql(),
            'images' => $foto === '' ? [] : [
                'image_intro' => $foto,
                'image_intro_alt' => $alt,
                'image_fulltext' => $foto,
                'image_fulltext_alt' => $alt,
                // O mod_articles do Joomla 6.2 acrescenta texto a estes dois e avisa quando faltam.
                'float_intro' => '',
                'float_fulltext' => '',
            ],
        ]);
        if ($foto !== '') {
            // No console o plugin de campos não grava os valores do formulário: gravados aqui.
            $this->gravarCampo('autorizacao-imagem', $id, 'sem-pessoas');
        }
        if (!$modelo->executeTransition([$id], $this->idDaTransicao('Publicar'))) {
            // Transição recusada costuma ser uma regra de publicação (RN-31): confira foto e autorização.
            throw new RuntimeException("Falha ao publicar a notícia \"{$titulo}\": " . $modelo->getError());
        }
        $this->publicar($modelo, $id);
        // As duas primeiras com foto vão para os destaques da página inicial (chamado 31).
        if (in_array($posicao, self::DESTAQUES, true)) {
            $modelo->featured([$id], 1);
        }

        return $id;
    }

    /** @param array<string, mixed> $dados */
    private function salvarArtigo(ArticleModel $modelo, array $dados): int
    {
        $modelo->setState($modelo->getName() . '.id', 0);
        $dados += ['id' => 0, 'note' => self::NOTA_DOS_ARTIGOS, 'language' => '*', 'created' => $dados['publish_up']];
        if (!$modelo->save($dados)) {
            throw new RuntimeException("Falha ao criar \"{$dados['title']}\": " . $modelo->getError());
        }

        return (int) $modelo->getState('article.id');
    }

    /** No console, o plugin "Fluxo de trabalho - Publicação" não muda o estado depois da transição. */
    private function publicar(ArticleModel $modelo, int $id): void
    {
        $this->aplicacao()->set('plgWorkflowPublishing.com_content.article', [$id]);
        $ids = [$id];
        $modelo->publish($ids, 1);
    }

    /**
     * Foto ilustrativa de 1280 × 720 com blocos de cor, sem pessoas, como as do mockup.
     *
     * @param array{string, string} $paleta
     */
    private function desenharFoto(int $posicao, array $paleta): string
    {
        $imagem = imagecreatetruecolor(1280, 720);
        $cor = static fn (string $hex): int => (int) imagecolorallocate(
            $imagem,
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2))
        );
        imagefilledrectangle($imagem, 0, 0, 1280, 720, $cor($paleta[0]));
        imagefilledrectangle($imagem, 0, 430, 1280, 720, $cor('#5d6f88'));
        imagefilledrectangle($imagem, 150 + $posicao * 30, 260, 330 + $posicao * 30, 430, $cor($paleta[1]));
        imagefilledrectangle($imagem, 520, 300, 780, 430, $cor('#eef2f7'));
        imagefilledellipse($imagem, 1000, 350, 90, 90, $cor('#f28c28'));
        Folder::create(JPATH_ROOT . '/' . self::PASTA_DAS_FOTOS);
        $caminho = self::PASTA_DAS_FOTOS . "/noticia-{$posicao}.jpg";
        imagejpeg($imagem, JPATH_ROOT . '/' . $caminho, 82);

        return $caminho;
    }

    private function gravarCampo(string $nome, int $artigo, string $valor): void
    {
        $consulta = $this->banco()->getQuery(true)
            ->select('id')
            ->from($this->banco()->quoteName('#__fields'))
            ->where("context = 'com_content.article'")
            ->where('name = :nome')
            ->bind(':nome', $nome);
        $campo = (int) $this->banco()->setQuery($consulta)->loadResult();
        $linha = (object) ['field_id' => $campo, 'item_id' => (string) $artigo, 'value' => $valor];
        $this->banco()->insertObject('#__fields_values', $linha);
    }

    private function idDaTransicao(string $titulo): int
    {
        $consulta = $this->banco()->getQuery(true)
            ->select('t.id')
            ->from($this->banco()->quoteName('#__workflow_transitions', 't'))
            ->join('INNER', $this->banco()->quoteName('#__workflows', 'w'), 'w.id = t.workflow_id')
            ->where("w.title = 'Pautas'")
            ->where('t.title = :titulo')
            ->bind(':titulo', $titulo);

        return (int) $this->banco()->setQuery($consulta)->loadResult();
    }

    private function idDaCategoria(string $apelido): int
    {
        $consulta = $this->banco()->getQuery(true)
            ->select('id')
            ->from($this->banco()->quoteName('#__categories'))
            ->where("extension = 'com_content'")
            ->where('alias = :apelido')
            ->bind(':apelido', $apelido);

        return (int) $this->banco()->setQuery($consulta)->loadResult();
    }
}
