<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Site\Controller;

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** Telas 14 e 15: só para quem entrou (RN-ACH-01); quem não entrou vai para a tela de entrar e volta. */
final class DisplayController extends BaseController
{
    /** @var string */
    protected $default_view = 'meusachados';

    /** @param array<string, string> $urlparams */
    public function display($cachable = false, $urlparams = []): static
    {
        $usuario = $this->app->getIdentity();
        if ($usuario === null || $usuario->guest) {
            $volta = base64_encode(Uri::getInstance()->toString());
            $this->setRedirect(Route::_('index.php?option=com_users&view=login&return=' . $volta, false));

            return $this;
        }

        return parent::display(false, $urlparams);
    }
}
