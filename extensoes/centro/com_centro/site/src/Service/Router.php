<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Service;

use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Component\Router\RouterView;
use Joomla\CMS\Component\Router\RouterViewConfiguration;
use Joomla\CMS\Component\Router\Rules\MenuRules;
use Joomla\CMS\Component\Router\Rules\NomenuRules;
use Joomla\CMS\Component\Router\Rules\StandardRules;
use Joomla\CMS\Menu\AbstractMenu;

\defined('_JEXEC') or die;

/** Endereços pelos itens de menu ("/pedir-visita", "/enviar-noticia", "/meus-envios"), também na volta do envio. */
final class Router extends RouterView
{
    public function __construct(SiteApplication $app, AbstractMenu $menu)
    {
        $this->registerView(new RouterViewConfiguration('agenda'));
        $this->registerView(new RouterViewConfiguration('pedido'));
        $this->registerView(new RouterViewConfiguration('evento'));
        $this->registerView(new RouterViewConfiguration('noticia'));
        $this->registerView(new RouterViewConfiguration('manutencao'));
        $this->registerView(new RouterViewConfiguration('acesso'));
        $this->registerView(new RouterViewConfiguration('administrativo'));
        $this->registerView(new RouterViewConfiguration('meusadministrativos'));
        $this->registerView(new RouterViewConfiguration('agendacompleta'));
        $this->registerView(new RouterViewConfiguration('pedidos'));
        $this->registerView(new RouterViewConfiguration('modelos'));
        $this->registerView(new RouterViewConfiguration('contatos'));
        $this->registerView(new RouterViewConfiguration('visitantes'));
        $this->registerView(new RouterViewConfiguration('meusenvios'));
        parent::__construct($app, $menu);
        $this->attachRule(new MenuRules($this));
        $this->attachRule(new StandardRules($this));
        $this->attachRule(new NomenuRules($this));
    }
}
