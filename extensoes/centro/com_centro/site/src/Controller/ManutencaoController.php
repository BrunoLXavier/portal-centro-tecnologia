<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\PedidoDeManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Firjan\Component\Centro\Site\Model\ManutencaoModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** "Pedir manutenção": recebe o pedido, com o token CSRF do Joomla, de quem entrou ou não (RN-57). */
final class ManutencaoController extends BaseController
{
    public function enviar(): void
    {
        $this->checkToken();
        $bruto = $this->input->post->get('jform', [], 'array');
        $dados = is_array($bruto) ? $bruto : [];
        $pedido = new PedidoDeManutencao($dados);
        $conta = $this->conta();
        $resultado = CentroComponent::instancia()->manutencao()->pedir()->executar(
            $pedido,
            $conta,
            $this->chaveDoEnvio()
        );
        if ($resultado->foiEnviado()) {
            $this->aplicacao()->setUserState(ManutencaoModel::ESTADO_FORMULARIO, null);
            $this->aplicacao()->setUserState(ManutencaoModel::ESTADO_ENVIADO, [
                'numero' => $resultado->id,
                'tipo' => $pedido->tipo?->value,
                'prioridade' => $pedido->prioridade?->value,
                'com_conta' => $conta !== null,
            ]);
            $this->setRedirect(Route::_('index.php?option=com_centro&view=manutencao&layout=enviado', false));

            return;
        }
        $this->app->enqueueMessage(
            Text::_($resultado->foiBloqueado() ? 'COM_CENTRO_PEDIDO_BLOQUEADO' : 'COM_CENTRO_PEDIDO_REVISE'),
            $resultado->foiBloqueado() ? 'warning' : 'error'
        );
        unset($dados[PedidoDeManutencao::ARMADILHA]);
        $this->aplicacao()->setUserState(
            ManutencaoModel::ESTADO_FORMULARIO,
            ['dados' => $dados, 'erros' => $resultado->erros]
        );
        $this->setRedirect(Route::_('index.php?option=com_centro&view=manutencao', false));
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException('O pedido só vale no site.');
        }

        return $this->app;
    }

    private function conta(): ?Conta
    {
        $usuario = $this->app->getIdentity();

        return $usuario === null || $usuario->guest ? null : new Conta((int) $usuario->id);
    }

    /** Mesma chave do pedido de visita: IP somado ao cookie do navegador, embaralhados (RN-23). */
    private function chaveDoEnvio(): string
    {
        return ChaveDoEnvio::calcular(
            $this->input->server->getString('REMOTE_ADDR', ''),
            $this->input->cookie->getString(ChaveDoEnvio::COOKIE, ''),
            (string) $this->app->get('secret')
        );
    }
}
