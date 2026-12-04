<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Firjan\Component\Centro\Site\Model\PedidoModel;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** Tela 4: recebe o pedido, com o token CSRF do Joomla, e devolve a tela certa para cada resultado. */
final class PedidoController extends BaseController
{
    public function enviar(): void
    {
        $this->checkToken();
        $modelo = $this->getModel('Pedido', 'Site');
        if (!$modelo instanceof PedidoModel) {
            throw new RuntimeException('Modelo do pedido ausente.');
        }
        $bruto = $this->input->post->get('jform', [], 'array');
        $dados = $modelo->filtrar(is_array($bruto) ? $bruto : []);
        $erros = $modelo->errosDoFormulario($dados);
        if ($erros !== []) {
            $this->voltarAoFormulario($dados, ['erros' => $erros]);

            return;
        }
        $pedido = new PedidoDeVisita($dados);
        $resultado = CentroComponent::instancia()->pedirVisita()->executar(
            $pedido,
            $this->conta(),
            (int) ($dados['enviar_mesmo_assim'] ?? 0) === 1,
            $this->chaveDoEnvio()
        );
        $this->responder($modelo, $pedido, $dados, $resultado);
    }

    /** @param array<string, mixed> $dados */
    private function responder(
        PedidoModel $modelo,
        PedidoDeVisita $pedido,
        array $dados,
        ResultadoDoPedido $resultado
    ): void {
        if ($resultado->foiEnviado()) {
            $this->aplicacao()->setUserState(PedidoModel::ESTADO_FORMULARIO, null);
            $this->aplicacao()->setUserState(PedidoModel::ESTADO_ENVIADO, $modelo->resumo($pedido, $resultado));
            $this->setRedirect(Route::_('index.php?option=com_centro&view=pedido&layout=enviado', false));

            return;
        }
        if ($resultado->foiBloqueado()) {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_PEDIDO_BLOQUEADO'), 'warning');
        }
        $this->voltarAoFormulario($dados, [
            'erros' => $resultado->erros,
            'conflitos' => $modelo->conflitosParaATela($resultado->conflitos),
        ]);
    }

    /**
     * Guarda o que a pessoa digitou, para a tela voltar preenchida, com os erros ou o aviso de conflito.
     *
     * @param array<string, mixed> $dados
     * @param array{erros: array<string, string>, conflitos?: list<array<string, string>>} $retorno
     */
    private function voltarAoFormulario(array $dados, array $retorno): void
    {
        unset($dados[PedidoDeVisita::ARMADILHA], $dados['enviar_mesmo_assim']);
        $this->aplicacao()->setUserState(PedidoModel::ESTADO_FORMULARIO, ['dados' => $dados] + $retorno);
        if ($retorno['erros'] !== []) {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_PEDIDO_REVISE'), 'error');
        }
        $this->setRedirect(Route::_('index.php?option=com_centro&view=pedido', false));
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

    /** Ponto de atenção 4: IP somado ao cookie do navegador, embaralhados com o segredo do site. */
    private function chaveDoEnvio(): string
    {
        return ChaveDoEnvio::calcular(
            $this->input->server->getString('REMOTE_ADDR', ''),
            $this->input->cookie->getString(ChaveDoEnvio::COOKIE, ''),
            (string) $this->app->get('secret')
        );
    }
}
