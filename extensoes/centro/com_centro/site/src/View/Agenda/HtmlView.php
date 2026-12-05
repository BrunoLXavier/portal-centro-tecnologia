<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Agenda;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Página inicial: os blocos são módulos da posição "inicio" (ADR 0010); a agenda é o mod_centro_agenda. */
final class HtmlView extends BaseHtmlView
{
    public function display($tpl = null): void
    {
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_AGENDA_TITULO'));
        parent::display($tpl);
    }
}
