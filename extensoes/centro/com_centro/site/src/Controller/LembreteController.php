<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** RN-54: "Dispensar" o lembrete de "Contar como foi", com o token CSRF; só a dona do pedido consegue. */
final class LembreteController extends BaseController
{
    public function dispensar(): void
    {
        $this->checkToken();
        $usuario = $this->app->getIdentity();
        $conta = $usuario === null || $usuario->guest ? 0 : (int) $usuario->id;
        $visita = $this->input->getInt('visita');
        $dispensou = CentroComponent::instancia()->dispensarLembrete()->executar($conta, $visita);
        if (!$dispensou) {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_LEMBRETE_NAO_DISPENSADO'), 'warning');
        }
        $this->setRedirect(Route::_('index.php?option=com_centro&view=meusenvios', false));
    }
}
