<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Table;
use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar da tarefa 9: pautas pelo fluxo "Pautas", campos da notícia, permissão do
 * Contribuidor, menus "Enviar pauta" e "Todas as notícias" e o bloco Notícias da página inicial.
 */
trait ConfigurarNoticias
{
    private const SO_NO_PAINEL = 2;
    private const NOTICIAS_POR_PAGINA = 10;

    private function configurarNoticias(): void
    {
        $plugin = $this->extensao(['type' => 'plugin', 'folder' => 'workflow', 'element' => 'centro']);
        $plugin->enabled = 1;
        $this->gravar($plugin);
        $noticias = $this->categoriaEFilhas('noticias');
        $this->garantirCampo('com_content.article', 'autorizacao-imagem', 'A foto mostra pessoas?', [
            'type' => 'radio',
            'fieldparams' => ['options' => [
                'options0' => ['name' => 'Não', 'value' => 'sem-pessoas'],
                'options1' => ['name' => 'Sim, e autorizaram o uso da imagem', 'value' => 'autorizada'],
            ]],
            'assigned_cat_ids' => $noticias,
        ]);
        $this->garantirCampo('com_content.article', 'categoria-sugerida', 'Categoria sugerida pelo autor', [
            'type' => 'text',
            'params' => ['show_on' => self::SO_NO_PAINEL],
            'assigned_cat_ids' => $noticias,
        ]);
        $this->ligarFluxoEPermissao($noticias[0]);
        $this->permitirPreencherCampos();
        $redacao = $this->criarMenusDasNoticias($noticias[0]);
        $this->criarModuloDasNoticias($noticias[0], $redacao);
    }

    /** O fluxo "Pautas" vale para a árvore de Notícias; o Contribuidor cria artigos nela (RN-30). */
    private function ligarFluxoEPermissao(int $noticias): void
    {
        $fluxo = $this->modelo('com_workflow', 'Workflow')->getTable();
        $fluxo->load(['title' => 'Pautas', 'extension' => self::FLUXO]);
        $categorias = $this->modelo('com_categories', 'Category');
        $tabela = $categorias->getTable();
        $tabela->load($noticias);
        $parametros = new Registry($tabela->get('params'));
        $parametros->set('workflow_id', (int) $fluxo->get('id'));
        $dados = [
            'id' => $noticias,
            'extension' => 'com_content',
            'title' => $tabela->get('title'),
            'parent_id' => $tabela->get('parent_id'),
            'params' => $parametros->toArray(),
            'rules' => ['core.create' => [$this->grupo('Contribuidor') => 1]],
        ];
        if (!$categorias->save($dados)) {
            throw new RuntimeException('Falha ao ligar o fluxo às Notícias: ' . $categorias->getError());
        }
    }

    /**
     * Sem "Editar valor do campo" nos artigos, o Joomla mostra os campos da pauta desativados e descarta o que
     * o Contribuidor escolher (AGENTS.md, 15).
     */
    private function permitirPreencherCampos(): void
    {
        $ativo = new Asset($this->banco);
        if (!$ativo->loadByName('com_content')) {
            throw new RuntimeException('Permissões do com_content não encontradas.');
        }
        $regras = new Rules($ativo->rules);
        $regras->mergeAction('core.edit.value', [$this->grupo('Contribuidor') => 1]);
        $ativo->rules = (string) $regras;
        if (!$ativo->store()) {
            throw new RuntimeException('Falha ao gravar as permissões do com_content.');
        }
    }

    /** @return int ID do item "Todas as notícias" */
    private function criarMenusDasNoticias(int $noticias): int
    {
        // Formulário do centro, aberto a todos (RN-30), em /enviar-noticia; o item antigo, /enviar-pauta, é renomeado.
        $this->renomearItemDeMenu('enviar-pauta', 'enviar-noticia');
        $this->garantirItemDeMenu('Enviar notícia', 'enviar-noticia', 'index.php?option=com_centro&view=noticia', []);

        return $this->garantirItemDeMenu(
            'Todas as notícias',
            'noticias',
            'index.php?option=com_content&view=category&id=' . $noticias,
            ['params' => [
                'show_subcategory_content' => -1,
                'orderby_pri' => 'none',
                'orderby_sec' => 'rdate',
                'order_date' => 'published',
                'display_num' => self::NOTICIAS_POR_PAGINA,
                // Busca nativa no título (RF-53, chamado 28).
                'filter_field' => 'title',
                'show_pagination_limit' => 0,
            ]]
        );
    }

    /**
     * RN-33, chamado 31: na posição "noticias", primeiro as marcadas "Em destaque", com foto; depois as demais, só
     * em texto. A administração ajusta as duas quantidades nos módulos.
     */
    private function criarModuloDasNoticias(int $noticias, int $todas): void
    {
        $this->garantirModuloDeNoticias('Notícias em destaque', 1, $noticias, [
            'show_featured' => 'only',
            'count' => 3,
            'layout' => 'centro:destaques',
        ]);
        $this->garantirModuloDeNoticias('Notícias', 2, $noticias, [
            'show_featured' => 'hide',
            'count' => 3,
            'layout' => 'centro:noticias',
            'todas_as_noticias' => $todas,
        ]);
    }

    /** @param array<string, mixed> $parametros */
    private function garantirModuloDeNoticias(string $titulo, int $ordem, int $noticias, array $parametros): void
    {
        if ($this->jaNaInicial('mod_articles', (string) $parametros['layout'])) {
            return;
        }
        $chave = ['module' => 'mod_articles', 'position' => 'noticias', 'title' => $titulo];
        $this->garantir($this->modelo('com_modules', 'Module'), $chave, [
            'title' => $titulo,
            'ordering' => $ordem,
            'module' => 'mod_articles',
            'position' => 'noticias',
            'client_id' => 0,
            'published' => 1,
            'showtitle' => 0,
            'access' => self::ACESSO_PUBLICO,
            'language' => '*',
            'assignment' => 0,
            'assigned' => [],
            'params' => $parametros + [
                'catid' => [$noticias],
                'show_child_category_articles' => 1,
                'levels' => 3,
                'article_ordering' => 'a.publish_up',
                'article_ordering_direction' => 'DESC',
                'img_intro_full' => 'intro',
                'show_category' => 1,
            ],
        ]);
    }

    /** @param array<string, mixed> $extras */
    private function garantirItemDeMenu(string $titulo, string $apelido, string $link, array $extras): int
    {
        $opcao = (string) preg_replace('/^index\.php\?option=(\w+).*$/', '$1', $link);
        $chave = ['menutype' => self::MENU_DO_SITE, 'alias' => $apelido, 'client_id' => 0];

        return $this->garantir($this->modelo('com_menus', 'Item'), $chave, $extras + [
            'menutype' => self::MENU_DO_SITE,
            'title' => $titulo,
            'alias' => $apelido,
            'link' => $link,
            'type' => 'component',
            'component_id' => (int) $this->extensao(['type' => 'component', 'element' => $opcao])->extension_id,
            'published' => 1,
            'parent_id' => 1,
            'access' => self::ACESSO_PUBLICO,
            'language' => '*',
            'client_id' => 0,
            'browserNav' => 0,
            'home' => 0,
            'menuordering' => 0,
            'params' => [],
        ]);
    }

    private function renomearItemDeMenu(string $antigo, string $novo): void
    {
        $item = $this->modelo('com_menus', 'Item')->getTable();
        if (!$item->load(['menutype' => self::MENU_DO_SITE, 'alias' => $antigo, 'client_id' => 0])) {
            return;
        }
        $item->set('alias', $novo);
        $item->set('path', $novo);
        $item->store();
    }

    private function idDoItem(string $apelido): int
    {
        $item = $this->modelo('com_menus', 'Item')->getTable();
        $item->load(['menutype' => self::MENU_DO_SITE, 'alias' => $apelido, 'client_id' => 0]);

        return (int) $item->get('id');
    }

    private function grupo(string $titulo): int
    {
        return $this->idPeloTitulo($this->modelo('com_users', 'Group')->getTable(), $titulo);
    }

    private function nivel(string $titulo): int
    {
        return $this->idPeloTitulo($this->modelo('com_users', 'Level')->getTable(), $titulo);
    }

    private function idPeloTitulo(Table $tabela, string $titulo): int
    {
        if (!$tabela->load(['title' => $titulo])) {
            throw new RuntimeException("Não encontrado: {$titulo}");
        }

        return (int) $tabela->get('id');
    }
}
