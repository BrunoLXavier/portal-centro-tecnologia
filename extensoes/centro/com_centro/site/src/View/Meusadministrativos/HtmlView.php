<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\View\Meusadministrativos;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AdministrativoResumido;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/**
 * "Meus pedidos administrativos" (tela 8 do mockup da fase 5, RN-63, RN-96): só os da conta que entrou, nunca por
 * um ID do endereço; em "aguardando correção", o texto do financeiro e "Enviar o que falta" (RN-110).
 */
final class HtmlView extends BaseHtmlView
{
    /** @var list<AdministrativoResumido> */
    public array $pedidos = [];

    public function display($tpl = null): void
    {
        $usuario = Factory::getApplication()->getIdentity();
        if ($usuario === null || $usuario->guest) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $this->pedidos = CentroComponent::instancia()->administrativo()->meus()->executar((int) $usuario->id);
        $this->getDocument()->setTitle(Text::_('COM_CENTRO_MEUS_ADM_TITULO'));
        parent::display($tpl);
    }
}
