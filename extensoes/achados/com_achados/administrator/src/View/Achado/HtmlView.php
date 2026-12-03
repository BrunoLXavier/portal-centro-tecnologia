<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\View\Achado;

use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Blx\Component\Achados\Administrator\Model\AchadoModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 17: o chamado para a administração (RF-ACH-03). */
final class HtmlView extends BaseHtmlView
{
    public object $chamado;

    public int $diasDeRetencao = 180;

    public function display($tpl = null): void
    {
        $usuario = Factory::getApplication()->getIdentity();
        $modelo = $this->getModel();
        $gestor = $usuario !== null && $usuario->authorise('achados.gerir', 'com_achados');
        if (!$modelo instanceof AchadoModel || !$gestor) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $chamado = $modelo->chamado(Factory::getApplication()->getInput()->getInt('id'), (int) $usuario->id);
        if ($chamado === null) {
            throw new \RuntimeException(Text::_('COM_ACHADOS_NAO_ENCONTRADO'), 404);
        }
        $this->chamado = $chamado;
        $this->diasDeRetencao = AchadosComponent::instancia()->parametros()->diasDeRetencao();
        ToolbarHelper::title(Text::sprintf('COM_ACHADOS_ACHADO_N', (int) $chamado->achado->id));
        Toolbar::getInstance()->linkButton('back', 'JTOOLBAR_BACK')->url('index.php?option=com_achados&view=achados');
        parent::display($tpl);
    }
}
