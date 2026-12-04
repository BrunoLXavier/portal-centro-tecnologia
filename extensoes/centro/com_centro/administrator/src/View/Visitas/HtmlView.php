<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\View\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Model\VisitasModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Toolbar\ToolbarHelper;

\defined('_JEXEC') or die;

/** Tela 9: visitas (RN-16 e 6.1, Administração). */
final class HtmlView extends BaseHtmlView
{
    /** @var array{periodo: string, sala: int, estado: string, origem: string, conflito: int, busca: string} */
    public array $filtros;

    /** @var list<object> */
    public array $linhas = [];

    /** @var list<Opcao> */
    public array $salas = [];

    /** @var list<Opcao> */
    public array $motivos = [];

    public bool $podeGerir = false;

    public function display($tpl = null): void
    {
        $modelo = $this->getModel();
        if (!$modelo instanceof VisitasModel) {
            throw new \RuntimeException('Modelo de visitas ausente.');
        }
        $this->filtros = $modelo->filtros();
        $this->linhas = $modelo->linhas();
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $this->salas = $opcoes->todas(Lista::Salas);
        $this->motivos = $opcoes->ativas(Lista::MotivosRecusaCancelamento);
        $this->podeGerir = Factory::getApplication()->getIdentity()?->authorise('centro.visitas.gerir', 'com_centro')
            ?? false;
        $this->montarBarra();
        parent::display($tpl);
    }

    /** Pedido do site que ninguém abriu ainda. */
    public static function ehNovo(object $linha): bool
    {
        return $linha->origem === 'site' && $linha->aberta_em === null;
    }

    private function montarBarra(): void
    {
        ToolbarHelper::title(Text::_('COM_CENTRO_VISITAS'));
        if ($this->podeGerir) {
            $barra = Toolbar::getInstance();
            $barra->addNew('visita.add', 'COM_CENTRO_NOVA_VISITA');
            $barra->standardButton('publish', 'COM_CENTRO_APROVAR', 'visitas.aprovar')->listCheck(true);
            $barra->standardButton('unpublish', 'COM_CENTRO_RECUSAR', 'visitas.recusar')->listCheck(true);
            $barra->standardButton('cancel', 'COM_CENTRO_CANCELAR_VISITA', 'visitas.cancelar')->listCheck(true);
            $barra->delete('visitas.delete', 'JTOOLBAR_DELETE')->message('COM_CENTRO_CONFIRMA_EXCLUIR_VISITAS')
                ->listCheck(true);
        }
        if (Factory::getApplication()->getIdentity()?->authorise('core.admin', 'com_centro')) {
            ToolbarHelper::preferences('com_centro');
        }
    }
}
