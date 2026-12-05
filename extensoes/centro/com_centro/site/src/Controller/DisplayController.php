<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

final class DisplayController extends BaseController
{
    /** @var string */
    protected $default_view = 'pedido';

    /** Valor de setcookie: um ano, só pelo HTTP, enviado na volta do formulário. */
    private const VALIDADE_DO_COOKIE = 31536000;

    /**
     * @param bool $cachable
     * @param array<string, mixed> $urlparams
     */
    public function display($cachable = false, $urlparams = []): static
    {
        $vista = $this->input->getCmd('view', $this->default_view);
        if (in_array($vista, ['meusenvios', 'meusadministrativos'], true) && $this->app->getIdentity()->guest) {
            $volta = base64_encode(Uri::getInstance()->toString());
            $this->setRedirect(
                Route::_('index.php?option=com_users&view=login&return=' . $volta, false),
                Text::_('COM_CENTRO_MEUS_ENVIOS_ENTRE')
            );

            return $this;
        }
        if (in_array($vista, ['pedido', 'noticia', 'manutencao', 'administrativo'], true)) {
            $this->garantirCookieDoNavegador();
        }

        return parent::display(false, $urlparams);
    }

    /** Ponto de atenção 4: o limite de envios distingue navegadores que saem pelo mesmo IP. */
    private function garantirCookieDoNavegador(): void
    {
        $cookies = $this->input->cookie;
        if (ChaveDoEnvio::cookieValido($cookies->getString(ChaveDoEnvio::COOKIE, ''))) {
            return;
        }
        $cookies->set(ChaveDoEnvio::COOKIE, ChaveDoEnvio::novoCookie(), [
            'expires' => time() + self::VALIDADE_DO_COOKIE,
            'path' => Uri::root(true) . '/',
            'secure' => Uri::getInstance()->isSsl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
}
