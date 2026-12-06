<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Unidades e equipes (RN-165): excluir o que foi marcado na árvore, unidades, coordenações e gestores juntos, pelos
 * modelos de cada um, que já cuidam das ligações.
 */
final class EquipesController extends BaseController
{
    /**
     * O campo marcado na árvore e o modelo que exclui; gestores primeiro, porque a unidade com gestores não sai.
     *
     * @var array<string, string>
     */
    private const MARCADOS = ['gestores' => 'Coordenador', 'coordenacoes' => 'Coordenacao', 'cid' => 'Unidade'];

    public function excluir(): void
    {
        $this->checkToken();
        if (!($this->app->getIdentity()?->authorise('centro.listas.gerir', 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $excluidos = 0;
        foreach (self::MARCADOS as $campo => $nome) {
            $marcados = array_map('intval', (array) $this->input->get($campo, [], 'array'));
            $ids = array_values(array_unique(array_filter($marcados)));
            $modelo = $this->getModel($nome, 'Administrator', ['ignore_request' => true]);
            if ($ids === [] || !$modelo instanceof AdminModel) {
                continue;
            }
            if (!$modelo->delete($ids)) {
                $this->app->enqueueMessage((string) $modelo->getError(), 'warning');
                continue;
            }
            $excluidos += \count($ids);
        }
        if ($excluidos > 0) {
            $this->setMessage(Text::plural('COM_CENTRO_EQUIPES_N_EXCLUIDOS', $excluidos));
        }
        $this->setRedirect(Route::_('index.php?option=com_centro&view=equipes', false));
    }
}
