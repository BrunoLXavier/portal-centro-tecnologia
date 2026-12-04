<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** RN-60 (tela 9 do mockup da fase 2): muda o estado de um pedido de manutenção, com o token CSRF do Joomla. */
final class ManutencaoController extends BaseController
{
    public function mudar(): void
    {
        $this->checkToken();
        if (!($this->app->getIdentity()?->authorise('centro.manutencao.gerir', 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $numero = $this->input->getInt('id');
        $erro = CentroComponent::instancia()->manutencao()->mudarEstado()->executar(
            $numero,
            $this->input->getCmd('estado', ''),
            $this->input->getString('motivo', '')
        );
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=manutencao&id=' . $numero, false),
            $erro ?? Text::_('COM_CENTRO_MANUTENCAO_ESTADO_GRAVADO'),
            $erro === null ? 'message' : 'error'
        );
    }
}
