<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Coordenador;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Criar ou editar: Quem está no prédio (tela 27, RN-42). */
final class HtmlView extends BaseHtmlView
{
    public Form $form;

    public object $item;

    public function display($tpl = null): void
    {
        $form = $this->get('Form');
        $item = $this->get('Item');
        if (!$form instanceof Form || !is_object($item)) {
            throw new \RuntimeException('Registro não encontrado.', 404);
        }
        $this->form = $form;
        $this->item = $item;
        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        $titulo = empty($item->id) ? 'COM_CENTRO_NOVO_COORDENADOR' : 'COM_CENTRO_EDITAR_COORDENADOR';
        ToolbarHelper::title(Text::_($titulo));
        ToolbarHelper::apply('coordenador.apply');
        ToolbarHelper::save('coordenador.save');
        ToolbarHelper::save2new('coordenador.save2new');
        ToolbarHelper::cancel('coordenador.cancel', empty($item->id) ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
        parent::display($tpl);
    }
}
