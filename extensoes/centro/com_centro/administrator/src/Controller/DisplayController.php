<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Helper\PermissoesDasTelas;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use RuntimeException;

\defined('_JEXEC') or die;

final class DisplayController extends BaseController
{
    /** @var string */
    protected $default_view = 'inicio';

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
        if (!PermissoesDasTelas::podeVer($usuario, $tela)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return parent::display($cachable, $urlparams);
    }
}
