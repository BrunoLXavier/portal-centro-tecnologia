<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Helper\PermissoesDasTelas;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

final class DisplayController extends BaseController
{
    /** @var string */
    protected $default_view = 'inicio';

    /** Telas que saíram e a que as substitui, para quem guardou o endereço antigo (RF-76). */
    private const SUBSTITUIDAS = [
        'cadastros' => 'opcoes',
        'unidades' => 'equipes',
        'coordenacoes' => 'equipes',
        'coordenadores' => 'equipes',
    ];

    /**
     * RF-15: cada tela exige a sua permissão; quem abre o Centro sem dizer a tela vai para a página Início (RN-163).
     *
     * @param bool $cachable
     * @param array<string, mixed> $urlparams
     */
    public function display($cachable = false, $urlparams = []): static
    {
        $usuario = $this->app->getIdentity();
        if ($usuario === null) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $tela = $this->input->getCmd('view', $this->default_view);
        if (isset(self::SUBSTITUIDAS[$tela])) {
            $this->setRedirect(Route::_('index.php?option=com_centro&view=' . self::SUBSTITUIDAS[$tela], false));

            return $this;
        }
        if (!PermissoesDasTelas::podeVer($usuario, $tela)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return parent::display($cachable, $urlparams);
    }
}
