<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Agenda;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AgendaPublica;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Página inicial: cartão "Agora / A seguir" e agenda da semana (RN-17 a RN-20), sem login. */
final class HtmlView extends BaseHtmlView
{
    public AgendaPublica $agenda;

    public function display($tpl = null): void
    {
        $this->agenda = CentroComponent::instancia()->consultarAgendaPublica()->executar();
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_AGENDA_TITULO'));
        parent::display($tpl);
    }
}
