<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use Firjan\Component\Centro\Site\Helper\Formato;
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
        // A volta ao formulário recebe aaaa-mm-dd hh:mm: o calendário lê dd/mm/aaaa como mês/dia.
        foreach (['inicio_em', 'fim_em'] as $campo) {
            $dados[$campo] = CamposDoFormulario::instante(trim((string) ($dados[$campo] ?? '')));
        }
        $erros = $modelo->errosDoFormulario($dados);
        if ($erros !== []) {
            $this->voltarAoFormulario($dados, ['erros' => $erros]);

            return;
        }
        $pedido = new PedidoDeVisita($dados);
        $resultado = CentroComponent::instancia()->pedirVisita()->executar(
            $pedido,
            $this->conta($modelo),
            (int) ($dados['enviar_mesmo_assim'] ?? 0) === 1,
            $this->chaveDoEnvio()
        );
        $this->responder($modelo, $pedido, $dados, $resultado);
    }

    /**
     * Chamado 22: as salas ocupadas por visitas aprovadas no horário escolhido, para o formulário marcar.
     * Responde JSON {"<id da sala>": "ocupada das 14h30 às 17h"}; só sala e horário, como a agenda pública (RN-18).
     */
    public function ocupacao(): void
    {
        $ocupadas = [];
        $intervalo = $this->intervaloPedido();
        $visitas = $intervalo === null
            ? []
            : CentroComponent::instancia()->consultarSalasOcupadas()->executar($intervalo);
        foreach ($visitas as $visita) {
            $horario = Formato::horario(
                $visita->intervalo->inicio->format('H:i'),
                $visita->intervalo->fim->format('H:i')
            );
            $anterior = $ocupadas[(string) $visita->salaId] ?? '';
            $ocupadas[(string) $visita->salaId] = $anterior === '' ? $horario : "{$anterior} e das {$horario}";
        }
        $textos = array_map(
            static fn (string $horarios): string => Text::sprintf('COM_CENTRO_PEDIDO_SALA_OCUPADA', $horarios),
            $ocupadas
        );
        $aplicacao = $this->aplicacao();
        $aplicacao->setHeader('Content-Type', 'application/json; charset=utf-8');
        $aplicacao->sendHeaders();
        echo json_encode((object) $textos, JSON_UNESCAPED_UNICODE);
        $aplicacao->close();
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

    /** O período escolhido no formulário; nulo enquanto ele não se lê ou o fim não vem depois do início. */
    private function intervaloPedido(): ?Intervalo
    {
        $instantes = (new DadosDaVisita([
            'inicio_em' => CamposDoFormulario::instante($this->input->getString('inicio_em', '')),
            'fim_em' => CamposDoFormulario::instante($this->input->getString('fim_em', '')),
        ]))->instantes();
        if ($instantes === null || $instantes[1] <= $instantes[0]) {
            return null;
        }

        return new Intervalo(...$instantes);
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

    private function conta(PedidoModel $modelo): ?Conta
    {
        $usuario = $this->app->getIdentity();
        if ($usuario === null || $usuario->guest) {
            return null;
        }

        return new Conta((int) $usuario->id, $modelo->nomeDoCargo((int) $usuario->id));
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
