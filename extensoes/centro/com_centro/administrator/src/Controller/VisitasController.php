<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Ações em lote da tela 9: aprovar, recusar e cancelar (RN-10, RN-11); excluir é o nativo. */
final class VisitasController extends AdminController
{
    /** @var string */
    protected $text_prefix = 'COM_CENTRO_VISITAS';

    public function aprovar(): void
    {
        $this->mudarEstado(EstadoVisita::Aprovada);
    }

    public function recusar(): void
    {
        $this->mudarEstado(EstadoVisita::Recusada);
    }

    public function cancelar(): void
    {
        $this->mudarEstado(EstadoVisita::Cancelada);
    }

    /** @param array<string, mixed> $config */
    public function getModel(
        $name = 'Visita',
        $prefix = 'Administrator',
        $config = ['ignore_request' => true]
    ): BaseDatabaseModel {
        return parent::getModel($name, $prefix, $config);
    }

    private function mudarEstado(EstadoVisita $destino): void
    {
        $this->checkToken();
        $this->setRedirect(Route::_('index.php?option=com_centro&view=visitas', false));
        if (!($this->app->getIdentity()?->authorise('centro.visitas.gerir', 'com_centro') ?? false)) {
            $this->setMessage(Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'), 'error');

            return;
        }
        $ids = array_values(array_filter(array_map('intval', (array) $this->input->get('cid', [], 'array'))));
        $motivo = $this->input->getInt('motivo_id');
        $relatorio = CentroComponent::instancia()->mudarEstadoDeVisitas()
            ->executar($ids, $destino, $motivo > 0 ? $motivo : null);
        if ($relatorio->mudaram > 0) {
            $chave = 'COM_CENTRO_N_VISITAS_' . strtoupper($destino->value);
            $this->app->enqueueMessage(Text::plural($chave, $relatorio->mudaram));
        }
        foreach (array_unique($relatorio->naoMudaram) as $motivoDaFalha) {
            $vezes = count(array_keys($relatorio->naoMudaram, $motivoDaFalha, true));
            $mensagem = Text::sprintf('COM_CENTRO_N_VISITAS_NAO_MUDARAM', $vezes, $motivoDaFalha);
            $this->app->enqueueMessage($mensagem, 'warning');
        }
    }
}
