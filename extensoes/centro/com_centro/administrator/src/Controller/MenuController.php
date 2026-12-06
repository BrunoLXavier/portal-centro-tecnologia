<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Helper\MenuDoSuperusuario;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/** RN-162 (chamado 117): o botão "Centro | Joomla" do superusuário: task=menu.trocar&para=centro|joomla. */
final class MenuController extends BaseController
{
    public function trocar(): void
    {
        $this->checkToken('get');
        $usuario = $this->app->getIdentity();
        if (!$usuario instanceof User || !MenuDoSuperusuario::eSuperusuario($usuario)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $menu = $this->input->getCmd('para', '') === MenuDoSuperusuario::CENTRO
            ? MenuDoSuperusuario::CENTRO : MenuDoSuperusuario::JOOMLA;
        if (!MenuDoSuperusuario::guardar($usuario, $menu)) {
            $this->app->enqueueMessage(Text::_('JERROR_AN_ERROR_HAS_OCCURRED'), 'error');
        }
        $this->setRedirect(Route::_(MenuDoSuperusuario::inicio($menu), false));
    }
}
