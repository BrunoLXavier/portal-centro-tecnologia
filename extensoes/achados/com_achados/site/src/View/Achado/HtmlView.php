<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Site\View\Achado;

use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Blx\Component\Achados\Administrator\Model\AchadoModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Tela 15: o chamado visto pelo autor; outra pessoa recebe 403 (RF-ACH-02). */
final class HtmlView extends BaseHtmlView
{
    public object $chamado;

    public function display($tpl = null): void
    {
        $aplicacao = Factory::getApplication();
        $usuario = $aplicacao->getIdentity();
        $aplicacao->getLanguage()->load('com_achados', JPATH_ADMINISTRATOR . '/components/com_achados');
        $id = $aplicacao->getInput()->getInt('id');
        $achado = AchadosComponent::instancia()->consulta()->achado($id);
        // Confere o autor antes de abrir, para não marcar como lido o chamado de outra pessoa.
        if ($achado === null || (int) $achado->autor_id !== (int) $usuario?->id) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $modelo = AchadosComponent::instancia()->getMVCFactory()->createModel('Achado', 'Administrator');
        $chamado = $modelo instanceof AchadoModel ? $modelo->chamado($id, (int) $usuario?->id) : null;
        if ($chamado === null) {
            throw new \RuntimeException(Text::_('COM_ACHADOS_NAO_ENCONTRADO'), 404);
        }
        $this->chamado = $chamado;
        $this->getDocument()->setTitle(Text::_('COM_ACHADOS_MEUS'));
        parent::display($tpl);
    }
}
