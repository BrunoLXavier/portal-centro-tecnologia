<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Opcao;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Criar ou editar uma opção de lista (tela 11). */
final class HtmlView extends BaseHtmlView
{
    public Form $form;

    public object $item;

    public function display($tpl = null): void
    {
        $form = $this->get('Form');
        $item = $this->get('Item');
        if (!$form instanceof Form || !is_object($item)) {
            throw new \RuntimeException('Opção não encontrada.', 404);
        }
        $this->form = $form;
        $this->item = $item;
        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        ToolbarHelper::title(Text::_(empty($item->id) ? 'COM_CENTRO_NOVA_OPCAO' : 'COM_CENTRO_EDITAR_OPCAO'));
        ToolbarHelper::apply('opcao.apply');
        ToolbarHelper::save('opcao.save');
        ToolbarHelper::save2new('opcao.save2new');
        ToolbarHelper::cancel('opcao.cancel', empty($item->id) ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
        parent::display($tpl);
    }
}
