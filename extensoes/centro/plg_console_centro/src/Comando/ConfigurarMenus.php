<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\MVC\Model\AdminModel;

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
    private const MINHA_AREA = 'index.php?option=com_centro&view=meusenvios';

    /** @var list<array{string, string, string, int}> título, apelido, link e nível de acesso */
    private static array $itensDeMenu = [
        ['Pedir visita', 'pedir-visita', 'index.php?option=com_centro&view=pedido', self::ACESSO_PUBLICO],
        // RN-25: o evento tem página própria.
        ['Pedir evento', 'pedir-evento', 'index.php?option=com_centro&view=evento', self::ACESSO_PUBLICO],
        // RN-57: aberto a todos, como a visita.
        ['Pedir manutenção', 'pedir-manutencao', 'index.php?option=com_centro&view=manutencao', self::ACESSO_PUBLICO],
        // RN-85: aberto a todos, depois da manutenção.
        ['Pedir acesso', 'pedir-acesso', 'index.php?option=com_centro&view=acesso', self::ACESSO_PUBLICO],
        // RN-105: aberto a todos, depois do acesso.
        [
            'Pedido administrativo',
            'pedido-administrativo',
            'index.php?option=com_centro&view=administrativo',
            self::ACESSO_PUBLICO,
        ],
        // RN-126 (achado 96): a página com um cartão por formulário, no lugar deles na linha do menu.
        ['Pedidos', 'pedidos', 'index.php?option=com_centro&view=pedidos', self::ACESSO_PUBLICO],
        // RN-160: aberta a todos, pelo cartão da página Pedidos; não entra na linha do menu.
        [
            'Modelos de documentos',
            'modelos-de-documentos',
            'index.php?option=com_centro&view=modelos',
            self::ACESSO_PUBLICO,
        ],
        // RF-71: aberta a todos, como o bloco Contatos da página inicial.
        ['Contatos', 'contatos', 'index.php?option=com_centro&view=contatos', self::ACESSO_PUBLICO],
        // RN-94 (achado 89): sai do botão no fim da agenda, não da linha do menu.
        ['Agenda completa', 'agenda-completa', 'index.php?option=com_centro&view=agendacompleta', self::ACESSO_PUBLICO],
        // RN-100: aberto a todos, pelo Participe e pelo fim dos pedidos; não entra na linha do menu.
        [
            'Corrigir visitantes',
            'corrigir-visitantes',
            'index.php?option=com_centro&view=visitantes',
            self::ACESSO_PUBLICO,
        ],
        // Só quem entrou vê as próprias visitas e notícias (RF-50).
        ['Minhas visitas', 'minhas-visitas', 'index.php?option=com_centro&view=meusenvios', self::ACESSO_REGISTRADOS],
        [
            'Minhas notícias',
            'minhas-noticias',
            'index.php?option=com_centro&view=meusenvios&layout=noticias',
            self::ACESSO_REGISTRADOS,
        ],
        // RN-96 (achado 92): um item por formulário em Minha área.
        ['Meus eventos', 'meus-eventos', self::MINHA_AREA . '&layout=eventos', self::ACESSO_REGISTRADOS],
        [
            'Minhas manutenções',
            'minhas-manutencoes',
            self::MINHA_AREA . '&layout=manutencoes',
            self::ACESSO_REGISTRADOS,
        ],
        ['Meus acessos', 'meus-acessos', self::MINHA_AREA . '&layout=acessos', self::ACESSO_REGISTRADOS],
        [
            'Meus pedidos administrativos',
            'meus-pedidos-administrativos',
            'index.php?option=com_centro&view=meusadministrativos',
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
        $this->criarApelido($itens, 'Meus envios', 'meus-envios', 'minhas-visitas');
        // RN-96: o item antigo de Minhas solicitações vira apelido de Minhas manutenções.
        $this->criarApelido($itens, 'Minhas solicitações', 'minhas-solicitacoes', 'minhas-manutencoes');
    }

    /** Quem guardou um endereço antigo, como "meus-envios", cai no item que o substituiu. */
    private function criarApelido(AdminModel $itens, string $titulo, string $alias, string $destino): void
    {
        $alvo = $itens->getTable();
        $alvo->load(['menutype' => self::MENU_DO_SITE, 'alias' => $destino, 'client_id' => 0]);
        $this->garantir($itens, ['menutype' => self::MENU_DO_SITE, 'alias' => $alias, 'client_id' => 0], [
            'menutype' => self::MENU_DO_SITE,
            'title' => $titulo,
            'alias' => $alias,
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
            'params' => ['aliasoptions' => (int) $alvo->get('id'), 'alias_redirect' => 1, 'menu_show' => 0],
        ]);
    }
}
