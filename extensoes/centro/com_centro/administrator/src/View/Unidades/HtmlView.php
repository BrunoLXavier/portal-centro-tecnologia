<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Unidades;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 27: unidades de "Quem está no prédio" (RN-42, chamado 33). */
final class HtmlView extends BaseHtmlView
{
    /** @var list<object> */
    public array $itens = [];

    public bool $podeGerir = false;

    public function display($tpl = null): void
    {
        $itens = $this->get('Items');
        $this->itens = is_array($itens) ? array_values($itens) : [];
        $this->podeGerir = Factory::getApplication()->getIdentity()?->authorise('centro.listas.gerir', 'com_centro')
            ?? false;
        ToolbarHelper::title(Text::_('COM_CENTRO_UNIDADES'));
        if ($this->podeGerir) {
            $barra = Toolbar::getInstance();
            $barra->addNew('unidade.add', 'COM_CENTRO_NOVO_UNIDADE');
            $barra->publish('unidades.publish', 'JTOOLBAR_PUBLISH')->listCheck(true);
            $barra->unpublish('unidades.unpublish', 'JTOOLBAR_UNPUBLISH')->listCheck(true);
            $barra->delete('unidades.delete', 'JTOOLBAR_DELETE')->message('COM_CENTRO_CONFIRMA_EXCLUIR_PREDIO')
                ->listCheck(true);
        }
        parent::display($tpl);
    }
}
