<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Coordenador;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Criar ou editar: Quem está no prédio (tela 27, RN-42). */
final class HtmlView extends BaseHtmlView
{
    public Form $form;

    public object $item;

    /** RN-145: se há conta no site com o e-mail do gestor, sem diferença de maiúsculas; nulo num gestor novo. */
    public ?bool $temConta = null;

    public function display($tpl = null): void
    {
        $form = $this->get('Form');
        $item = $this->get('Item');
        if (!$form instanceof Form || !is_object($item)) {
            throw new \RuntimeException('Registro não encontrado.', 404);
        }
        $this->form = $form;
        $this->item = $item;
        if (!empty($item->id)) {
            $this->temConta = $this->contaPeloEmail((string) $item->email);
        }
        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        $titulo = empty($item->id) ? 'COM_CENTRO_NOVO_COORDENADOR' : 'COM_CENTRO_EDITAR_COORDENADOR';
        ToolbarHelper::title(Text::_($titulo));
        ToolbarHelper::apply('coordenador.apply');
        ToolbarHelper::save('coordenador.save');
        ToolbarHelper::save2new('coordenador.save2new');
        ToolbarHelper::cancel('coordenador.cancel', empty($item->id) ? 'JTOOLBAR_CANCEL' : 'JTOOLBAR_CLOSE');
        parent::display($tpl);
    }

    private function contaPeloEmail(string $email): bool
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $email = mb_strtolower(trim($email));
        $consulta = $banco->getQuery(true)
            ->select('COUNT(*)')
            ->from($banco->quoteName('#__users'))
            ->where('LOWER(email) = :email')
            ->bind(':email', $email);

        return (int) $banco->setQuery($consulta)->loadResult() > 0;
    }
}
