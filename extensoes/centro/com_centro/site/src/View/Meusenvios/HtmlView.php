<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Meusenvios;

use Firjan\Component\Centro\Site\Model\MeusenviosModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Tela 8: só para quem entrou; o DisplayController manda quem não entrou para a tela de entrar. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $visitas = [];

    /** @var list<object> */
    public array $pautas = [];

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        $usuario = Factory::getApplication()->getIdentity();
        if (!$modelo instanceof MeusenviosModel || $usuario === null || $usuario->guest) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $this->visitas = $modelo->visitas((int) $usuario->id);
        $this->pautas = $modelo->pautas((int) $usuario->id);
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_MEUS_ENVIOS_TITULO'));
        parent::display($tpl);
    }
}
