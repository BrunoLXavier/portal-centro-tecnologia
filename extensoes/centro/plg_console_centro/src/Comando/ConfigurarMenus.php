<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

\defined('_JEXEC') or die;

/** Parte do centro:configurar da tarefa 5: itens de menu do site para as telas 4 e 8. */
trait ConfigurarMenus
{
    private const MENU_DO_SITE = 'mainmenu';
    private const ACESSO_PUBLICO = 1;
    private const ACESSO_REGISTRADOS = 2;

    /** @var list<array{string, string, string, int}> título, apelido, link e nível de acesso */
    private static array $itensDeMenu = [
        ['Pedir visita', 'pedir-visita', 'index.php?option=com_centro&view=pedido', self::ACESSO_PUBLICO],
        // Só quem entrou vê "Meus envios" (RF-50).
        ['Meus envios', 'meus-envios', 'index.php?option=com_centro&view=meusenvios', self::ACESSO_REGISTRADOS],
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
    }
}
