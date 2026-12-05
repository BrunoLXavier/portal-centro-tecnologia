<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Cadastros;

use Firjan\Component\Centro\Administrator\Helper\AbasDosCadastros;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** RF-72 (tela 10 do mockup dos chamados 99 a 108): os atalhos para as seis telas de Cadastros. */
final class HtmlView extends BaseHtmlView
{
    /** @var list<string> as telas que a pessoa abre */
    public array $telas = [];

    public function display($tpl = null): void
    {
        $this->telas = AbasDosCadastros::visiveis();
        ToolbarHelper::title(Text::_('COM_CENTRO_CADASTROS'));
        parent::display($tpl);
    }
}
