<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** RF-74: apagar modelos; o Word sai do disco e os PDFs já gerados ficam nos pedidos. */
final class ModelosController extends BaseController
{
    public function delete(): void
    {
        $this->checkToken();
        if (!($this->app->getIdentity()?->authorise('centro.listas.gerir', 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $ids = array_filter(array_map('intval', (array) $this->input->get('cid', [], 'array')));
        $salvar = CentroComponent::instancia()->modelos()->salvar();
        foreach ($ids as $id) {
            $salvar->apagar($id);
        }
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=modelos', false),
            Text::plural('COM_CENTRO_MODELOS_N_APAGADOS', count($ids))
        );
    }
}
