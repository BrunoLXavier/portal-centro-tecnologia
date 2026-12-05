<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

\defined('_JEXEC') or die;

/**
 * Parte do centro:configurar da tarefa 5: itens de menu do site para as telas 4 e 8. Minhas visitas e Minhas
 * notícias em páginas separadas; o endereço antigo "meus-envios" vira um apelido de Minhas visitas (achado 82).
 */
trait ConfigurarMenus
{
    private const MENU_DO_SITE = 'mainmenu';
    private const ACESSO_PUBLICO = 1;
    private const ACESSO_REGISTRADOS = 2;

    /** @var list<array{string, string, string, int}> título, apelido, link e nível de acesso */
    private static array $itensDeMenu = [
        ['Pedir visita', 'pedir-visita', 'index.php?option=com_centro&view=pedido', self::ACESSO_PUBLICO],
        // RN-25: o evento tem página própria.
        ['Pedir evento', 'pedir-evento', 'index.php?option=com_centro&view=evento', self::ACESSO_PUBLICO],
        // RN-57: aberto a todos, como a visita.
        ['Pedir manutenção', 'pedir-manutencao', 'index.php?option=com_centro&view=manutencao', self::ACESSO_PUBLICO],
        // RN-85: aberto a todos, depois da manutenção.
        ['Pedir acesso', 'pedir-acesso', 'index.php?option=com_centro&view=acesso', self::ACESSO_PUBLICO],
        // Só quem entrou vê as próprias visitas e notícias (RF-50).
        ['Minhas visitas', 'minhas-visitas', 'index.php?option=com_centro&view=meusenvios', self::ACESSO_REGISTRADOS],
        [
            'Minhas notícias',
            'minhas-noticias',
            'index.php?option=com_centro&view=meusenvios&layout=noticias',
            self::ACESSO_REGISTRADOS,
        ],
        // RN-63: os pedidos às equipes, a começar pela manutenção.
        [
            'Minhas solicitações',
            'minhas-solicitacoes',
            'index.php?option=com_centro&view=meusenvios&layout=solicitacoes',
            self::ACESSO_REGISTRADOS,
        ],
    ];

    private function criarMenus(): void
    {
        $componente = (int) $this->extensao(['type' => 'component', 'element' => 'com_centro'])->extension_id;
        $itens = $this->modelo('com_menus', 'Item');
        foreach (self::$itensDeMenu as [$titulo, $apelido, $link, $acesso]) {
            $this->garantir($itens, ['menutype' => self::MENU_DO_SITE, 'link' => $link, 'client_id' => 0], [
                'menutype' => self::MENU_DO_SITE,
                'title' => $titulo,
                'alias' => $apelido,
                'link' => $link,
                'type' => 'component',
                'component_id' => $componente,
                'published' => 1,
                'parent_id' => 1,
                'access' => $acesso,
                'language' => '*',
                'client_id' => 0,
                'browserNav' => 0,
                'home' => 0,
                'menuordering' => 0,
                'params' => [],
            ]);
        }
        $this->criarApelidoDeMeusEnvios($itens);
    }

    /** Quem guardou o endereço "meus-envios" cai em Minhas visitas. */
    private function criarApelidoDeMeusEnvios(\Joomla\CMS\MVC\Model\AdminModel $itens): void
    {
        $visitas = $itens->getTable();
        $visitas->load(['menutype' => self::MENU_DO_SITE, 'alias' => 'minhas-visitas', 'client_id' => 0]);
        $this->garantir($itens, ['menutype' => self::MENU_DO_SITE, 'alias' => 'meus-envios', 'client_id' => 0], [
            'menutype' => self::MENU_DO_SITE,
            'title' => 'Meus envios',
            'alias' => 'meus-envios',
            'link' => 'index.php?Itemid=',
            'type' => 'alias',
            'component_id' => 0,
            'published' => 1,
            'parent_id' => 1,
            'access' => self::ACESSO_REGISTRADOS,
            'language' => '*',
            'client_id' => 0,
            'browserNav' => 0,
            'home' => 0,
            'menuordering' => 0,
            'params' => ['aliasoptions' => (int) $visitas->get('id'), 'alias_redirect' => 1, 'menu_show' => 0],
        ]);
    }
}
