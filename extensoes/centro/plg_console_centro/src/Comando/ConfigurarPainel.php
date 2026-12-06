<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Nested;
use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Menu próprio do painel (RN-162, ADR 0012): o tipo de menu "Painel do Centro", com os grupos e os itens, e o módulo
 * de menu do painel apontado para ele. O superusuário vê, abaixo, um segundo módulo com o menu do Joomla. Cria só o
 * que falta: o que a administração mudou no menu fica como está.
 */
trait ConfigurarPainel
{
    private const MENU_DO_PAINEL = 'painel-do-centro';
    private const MODULO_DO_JOOMLA = 'Menu do Joomla';
    private const CENTRO = 'index.php?option=com_centro&view=';
    private const CONTAGEM = 'index.php?option=com_centro&task=contagem.pedidos&format=json&tipo=';

    /**
     * Grupo (título, apelido, ícone) e os itens: título, apelido, componente, link e o tipo da contagem (RN-163).
     *
     * @var list<array{array{string, string, string}, list<array{string, string, string, string, string}>}>
     */
    private static array $gruposDoPainel = [
        [['Pedidos', 'pedidos', 'tasks'], [
            ['Visitas e eventos', 'visitas', 'com_centro', self::CENTRO . 'visitas', 'visitas'],
            ['Visitantes do dia', 'visitantes-do-dia', 'com_centro', self::CENTRO . 'visitantesdodia', ''],
            ['Manutenção', 'manutencao', 'com_centro', self::CENTRO . 'manutencoes', 'manutencoes'],
            ['Acesso ao Parque', 'acesso', 'com_centro', self::CENTRO . 'acessos', 'acessos'],
            ['Administrativo', 'administrativo', 'com_centro', self::CENTRO . 'administrativos', 'administrativos'],
            [
                'Notícias enviadas',
                'noticias-enviadas',
                'com_centro',
                self::CENTRO . 'noticiasenviadas',
                'noticiasenviadas',
            ],
            ['Achados do site', 'achados', 'com_achados', 'index.php?option=com_achados&view=achados', ''],
        ]],
        [['Cadastros', 'cadastros', 'folder-open'], [
            ['Listas de opções', 'listas', 'com_centro', self::CENTRO . 'opcoes', ''],
            ['Unidades e equipes', 'equipes', 'com_centro', self::CENTRO . 'equipes', ''],
            ['Sugestões pendentes', 'sugestoes', 'com_centro', self::CENTRO . 'sugestoes', 'sugestoes'],
        ]],
        [['Configurações', 'configuracoes', 'cogs'], [
            ['Formulários', 'formularios', 'com_centro', self::CENTRO . 'formularios', ''],
            ['Tipos administrativos', 'tipos-administrativos', 'com_centro', self::CENTRO . 'tiposadministrativos', ''],
            ['Modelos de documentos', 'modelos', 'com_centro', self::CENTRO . 'modelos', ''],
        ]],
        [['Site', 'site', 'globe'], [
            ['Notícias e páginas', 'artigos', 'com_content', 'index.php?option=com_content&view=articles', ''],
            [
                'Página inicial',
                'pagina-inicial',
                'com_modules',
                'index.php?option=com_modules&view=modules&client_id=0&filter[position]=inicio',
                '',
            ],
            ['Usuários', 'usuarios', 'com_users', 'index.php?option=com_users&view=users', ''],
        ]],
    ];

    private function configurarPainel(): void
    {
        $this->criarSeFaltar($this->modelo('com_menus', 'Menu'), ['menutype' => self::MENU_DO_PAINEL], [
            'menutype' => self::MENU_DO_PAINEL,
            'title' => 'Painel do Centro',
            'description' => 'Menu do painel da administração (RN-162).',
            'client_id' => 1,
        ]);
        $itens = $this->modelo('com_menus', 'Item');
        $centro = (int) $this->extensao(['type' => 'component', 'element' => 'com_centro'])->extension_id;
        $this->criarInicio($itens, $centro);
        foreach (self::$gruposDoPainel as [[$titulo, $apelido, $icone], $filhos]) {
            $grupo = ['title' => $titulo, 'alias' => $apelido, 'type' => 'heading'];
            $grupo = $this->criarItemDoPainel($itens, $grupo, 1, ['img' => 'class:' . $icone]);
            foreach ($filhos as [$tituloDoItem, $apelidoDoItem, $componente, $link, $contagem]) {
                $extensao = $this->extensao(['type' => 'component', 'element' => $componente]);
                $this->criarItemDoPainel($itens, [
                    'title' => $tituloDoItem,
                    'alias' => $apelidoDoItem,
                    'type' => 'component',
                    'link' => $link,
                    'component_id' => (int) $extensao->extension_id,
                ], $grupo, ['params' => $contagem === '' ? [] : ['ajax-badge' => self::CONTAGEM . $contagem]]);
            }
        }
        $this->apontarModulosDoMenu();
    }

    /** RN-163: Início fica em cima dos grupos; o modelo do item só põe em primeiro um item que já existe. */
    private function criarInicio(AdminModel $itens, int $centro): void
    {
        $novo = !$itens->getTable()->load(['menutype' => self::MENU_DO_PAINEL, 'alias' => 'inicio', 'client_id' => 1]);
        $id = $this->criarItemDoPainel($itens, [
            'title' => 'Início',
            'alias' => 'inicio',
            'type' => 'component',
            'link' => self::CENTRO . 'inicio',
            'component_id' => $centro,
        ], 1, ['img' => 'class:home']);
        $tabela = $itens->getTable();
        if ($novo && $tabela instanceof Nested && $tabela->load($id)) {
            $tabela->setLocation(1, 'first-child');
            $tabela->store();
        }
    }

    /**
     * @param array<string, mixed> $item
     * @param array<string, mixed> $extras
     */
    private function criarItemDoPainel(AdminModel $itens, array $item, int $pai, array $extras): int
    {
        $chave = ['menutype' => self::MENU_DO_PAINEL, 'alias' => $item['alias'], 'parent_id' => $pai, 'client_id' => 1];

        return $this->criarSeFaltar($itens, $chave, $item + $extras + [
            'menutype' => self::MENU_DO_PAINEL,
            'link' => '',
            'component_id' => 0,
            'published' => 1,
            'parent_id' => $pai,
            'access' => self::ACESSO_PUBLICO,
            'language' => '*',
            'client_id' => 1,
            'browserNav' => 0,
            'home' => 0,
            'menuordering' => 0,
            'params' => [],
        ]);
    }

    /**
     * O módulo de menu do painel que mostra o menu do Joomla passa a mostrar o do Centro; sem a conferência do
     * Joomla, que sem os itens de Menus e Módulos abriria o "menu de recuperação" para o superusuário, que tem o
     * menu completo no segundo módulo.
     */
    private function apontarModulosDoMenu(): void
    {
        $modulos = $this->modelo('com_modules', 'Module');
        $tabela = $modulos->getTable();
        $consulta = $this->banco->getQuery(true)
            ->select('id')
            ->from('#__modules')
            ->where(['module = ' . $this->banco->quote('mod_menu'), 'client_id = 1', 'published = 1'])
            ->where('title <> ' . $this->banco->quote(self::MODULO_DO_JOOMLA));
        foreach ($this->banco->setQuery($consulta)->loadColumn() as $id) {
            $tabela->load((int) $id);
            $parametros = new Registry($tabela->get('params'));
            if (\in_array($parametros->get('menutype', '*'), ['', '*'], true)) {
                $parametros->set('menutype', self::MENU_DO_PAINEL);
                $parametros->set('check', 0);
                $tabela->set('params', $parametros->toString());
                $tabela->store();
            }
        }
        $this->criarSeFaltar($modulos, ['module' => 'mod_menu', 'client_id' => 1, 'title' => self::MODULO_DO_JOOMLA], [
            'title' => self::MODULO_DO_JOOMLA,
            'module' => 'mod_menu',
            'position' => 'menu',
            'ordering' => 99,
            'client_id' => 1,
            'published' => 1,
            'showtitle' => 0,
            'access' => $this->nivelDosSuperusuarios(),
            'language' => '*',
            'assignment' => 0,
            'assigned' => [],
            'params' => ['menutype' => '*', 'preset' => 'default', 'shownew' => 1, 'showhelp' => 1],
        ]);
    }

    private function nivelDosSuperusuarios(): int
    {
        $nivel = $this->modelo('com_users', 'Level')->getTable();
        if (!$nivel->load(['title' => 'Super Users'])) {
            throw new RuntimeException('Nível de acesso "Super Users" não encontrado.');
        }

        return (int) $nivel->get('id');
    }

    /**
     * Cria o registro só se nada casa com a chave; devolve o ID do que existe ou do novo.
     *
     * @param array<string, mixed> $chave
     * @param array<string, mixed> $dados
     */
    private function criarSeFaltar(AdminModel $modelo, array $chave, array $dados): int
    {
        $tabela = $modelo->getTable();
        if ($tabela->load($chave)) {
            return (int) $tabela->get('id');
        }

        return $this->garantir($modelo, $chave, $dados);
    }
}
