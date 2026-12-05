<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Pedidos;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/** Página Pedidos (RF-69, tela 1 do mockup da melhoria dos formulários): um cartão por formulário (RN-126). */
final class HtmlView extends BaseHtmlView
{
    public function display($tpl = null): void
    {
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_PEDIDOS_TITULO'));
        parent::display($tpl);
    }
}
