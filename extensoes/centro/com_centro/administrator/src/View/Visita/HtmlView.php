<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Visita;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteGravado;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\NomesDaFicha;
use Firjan\Component\Centro\Administrator\Helper\OutrosDaFicha;
use Firjan\Component\Centro\Administrator\Model\VisitaModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\User\UserFactoryInterface;

\defined('_JEXEC') or die;

/** Tela 10: registrar ou editar visita, com o aviso de conflito no topo, sem impedir o salvamento (RN-16). */
final class HtmlView extends BaseHtmlView
{
    public Form $form;

    public object $item;

    /** @var list<object> */
    public array $conflitos = [];

    /** O último salvar parou no conflito: a tela oferece "Salvar mesmo assim". */
    public bool $pedeConfirmacao = false;

    public string $registradoPor = '';

    /** @var list<DocumentoGuardado> documentos do evento (RN-49, RF-13) */
    public array $documentos = [];

    /** @var list<VisitanteGravado> os visitantes do pedido, para a aba Visitantes (RN-182) */
    public array $visitantes = [];

    /** RF-78: o texto do "Outro" de cada lista, pelo nome do campo no site. */
    public OutrosDaFicha $outros;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof VisitaModel) {
            throw new \RuntimeException('Modelo de visita ausente.');
        }
        $item = $modelo->getItem();
        if (!is_object($item)) {
            throw new \RuntimeException('Visita não encontrada.', 404);
        }
        $this->form = $modelo->getForm();
        // RN-119: o nome atual dos campos; o desligado que a visita não preencheu some, o preenchido vem marcado.
        NomesDaFicha::de(($item->natureza ?? 'visita') === 'evento' ? 'evento' : 'visita')
            ->noFormulario($this->form, ['nome' => 'demandante', 'tipo_id' => 'tipo_solicitacao_id']);
        $this->item = $item;
        $this->outros = OutrosDaFicha::de(
            ($item->natureza ?? 'visita') === 'evento' ? 'evento' : 'visita',
            (int) ($item->id ?? 0)
        );
        $this->conflitos = $modelo->conflitos($this->form->getData()->toArray());
        $this->pedeConfirmacao = $this->lerEApagarConfirmacao() && $this->conflitos !== [];
        if (!empty($item->id)) {
            $modelo->marcarAberta((int) $item->id);
            $this->documentos = CentroComponent::instancia()->anexosDoPedido()->daVisita((int) $item->id);
            $this->visitantes = CentroComponent::instancia()->visitantes()->repositorio()->daVisita((int) $item->id);
        }
        if (!empty($item->registrado_por)) {
            $this->registradoPor = Factory::getContainer()->get(UserFactoryInterface::class)
                ->loadUserById((int) $item->registrado_por)->name;
        }
        $this->montarBarra(empty($item->id));
        parent::display($tpl);
    }

    private function lerEApagarConfirmacao(): bool
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return false;
        }
        $pede = (bool) $aplicacao->getUserState(VisitaModel::ESTADO_CONFLITO, false);
        $aplicacao->setUserState(VisitaModel::ESTADO_CONFLITO, false);

        return $pede;
    }

    private function montarBarra(bool $nova): void
    {
        Factory::getApplication()->getInput()->set('hidemainmenu', true);
        ToolbarHelper::title(Text::_($nova ? 'COM_CENTRO_NOVA_VISITA' : 'COM_CENTRO_EDITAR_VISITA'));
        ToolbarHelper::apply('visita.apply');
        ToolbarHelper::save('visita.save');
        ToolbarHelper::save2new('visita.save2new', 'COM_CENTRO_SALVAR_E_REGISTRAR_OUTRA');
        ToolbarHelper::cancel('visita.cancel', 'COM_CENTRO_FECHAR_SEM_SALVAR');
    }
}
