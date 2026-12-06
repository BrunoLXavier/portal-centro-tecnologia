<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Tiposadministrativos;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/**
 * RN-106 (tela 13 do mockup da fase 5): os nove tipos do pedido administrativo, fixos, com o texto breve que aparece
 * no pedido. Só o texto muda: não há como criar, apagar nem desativar um tipo.
 */
final class HtmlView extends BaseHtmlView
{
    /** @var array<string, string> texto por valor do tipo */
    public array $textos = [];

    public function display($tpl = null): void
    {
        $this->textos = CentroComponent::instancia()->administrativo()->textos()->todos();
        ToolbarHelper::title(Text::_('COM_CENTRO_ADM_TIPOS'));
        // RN-171: Salvar na barra, como nas outras telas de edição.
        ToolbarHelper::apply('tiposadministrativos.salvar', 'JSAVE');
        parent::display($tpl);
    }
}
