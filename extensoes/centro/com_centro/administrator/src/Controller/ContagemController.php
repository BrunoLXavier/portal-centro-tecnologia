<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Painel\ContarPendentes;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Helper\PermissoesDasTelas;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * O número ao lado dos itens de Pedidos no menu do painel (RN-162), lido pelo parâmetro "ajax-badge" do item:
 * task=contagem.pedidos&tipo=<tela>&format=json. Responde só a quem abre a tela do tipo.
 */
final class ContagemController extends BaseController
{
    public function pedidos(): void
    {
        $tipo = $this->input->getCmd('tipo', '');
        $usuario = $this->app->getIdentity();
        $pode = $usuario instanceof User && PermissoesDasTelas::podeVer($usuario, $tipo);
        if (!ContarPendentes::conhece($tipo) || !$pode) {
            echo new JsonResponse(null, Text::_('JERROR_ALERTNOAUTHOR'), true);
            $this->app->close();

            return;
        }
        $pendencia = CentroComponent::instancia()->painel()->contarPendentes()->pendencia($tipo);
        echo new JsonResponse($pendencia->quantidade);
        $this->app->close();
    }
}
