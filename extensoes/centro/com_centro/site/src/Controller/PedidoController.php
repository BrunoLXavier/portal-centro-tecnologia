<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\CamposDoFormulario;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Model\PedidoModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use RuntimeException;

\defined('_JEXEC') or die;

/** Tela 4: recebe o pedido, com o token CSRF do Joomla, e devolve a tela certa para cada resultado. */
final class PedidoController extends BaseController
{
    use ComEnvioPeloSite;

    public function enviar(): void
    {
        $this->checkToken();
        $modelo = $this->getModel('Pedido', 'Site');
        if (!$modelo instanceof PedidoModel) {
            throw new RuntimeException('Modelo do pedido ausente.');
        }
        $dados = $this->dadosDoFormulario($modelo);
        $erros = $modelo->errosDoFormulario($dados);
        if ($erros !== []) {
            $this->voltarAoFormulario($modelo, $dados, ['erros' => $erros]);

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
     * Chamado 22: as salas ocupadas por pedidos aprovados no período escolhido, para o formulário marcar.
     * Responde JSON {"<id da sala>": "ocupada das 14h30 às 17h"}; só sala e período, como a agenda pública (RN-18).
     */
    public function ocupacao(): void
    {
        $ocupadas = [];
        $intervalo = $this->intervaloPedido();
        $visitas = $intervalo === null
            ? []
            : CentroComponent::instancia()->consultarSalasOcupadas()->executar($intervalo, $this->diasPedidos());
        foreach ($visitas as $visita) {
            $ocupadas[(string) $visita->salaId][] = self::quando($visita->intervalo);
        }
        $textos = array_map(
            static fn (array $periodos): string
                => Text::sprintf('COM_CENTRO_PEDIDO_SALA_OCUPADA', implode('; ', $periodos)),
            $ocupadas
        );
        $aplicacao = $this->aplicacao();
        $aplicacao->setHeader('Content-Type', 'application/json; charset=utf-8');
        $aplicacao->sendHeaders();
        echo json_encode((object) $textos, JSON_UNESCAPED_UNICODE);
        $aplicacao->close();
    }

    /** "das 14h às 16h" no mesmo dia; "de qui 10/12, 9h a sex 11/12, 12h" quando atravessa dias. */
    private static function quando(Intervalo $intervalo): string
    {
        [$inicio, $fim] = [$intervalo->inicio, $intervalo->fim];

        return $inicio->format('Y-m-d') === $fim->format('Y-m-d')
            ? Text::sprintf('COM_CENTRO_PEDIDO_DAS', Formato::horario($inicio->format('H:i'), $fim->format('H:i')))
            : Text::sprintf('COM_CENTRO_PEDIDO_DE_A', Formato::instanteCurto($inicio), Formato::instanteCurto($fim));
    }

    /** @param array<string, mixed> $dados */
    private function responder(
        PedidoModel $modelo,
        PedidoDeVisita $pedido,
        array $dados,
        ResultadoDoPedido $resultado
    ): void {
        if ($resultado->foiEnviado()) {
            $visitantes = $this->guardarVisitantes($resultado->id, $dados, $this->conta($modelo) !== null);
            $this->irParaAConfirmacao($modelo, $modelo->resumo($pedido, $resultado) + $visitantes);

            return;
        }
        if ($resultado->foiBloqueado()) {
            $this->app->enqueueMessage(Text::_('COM_CENTRO_PEDIDO_BLOQUEADO'), 'warning');
        }
        $this->voltarAoFormulario($modelo, $dados, [
            'erros' => $resultado->erros,
            'conflitos' => $modelo->conflitosParaATela($resultado->conflitos),
        ]);
    }

    /**
     * RN-200: os dias escolhidos, que chegam como "aaaa-mm-dd hh:mm|aaaa-mm-dd hh:mm" separados por ponto e vírgula;
     * os que não se leem ficam de fora.
     *
     * @return list<Intervalo>
     */
    private function diasPedidos(): array
    {
        $dias = [];
        foreach (explode(';', $this->input->getString('dias', '')) as $dia) {
            [$inicio, $fim] = array_pad(explode('|', $dia), 2, '');
            $instantes = (new DadosDaVisita(['inicio_em' => $inicio, 'fim_em' => $fim]))->instantes();
            if ($instantes !== null && $instantes[1] > $instantes[0]) {
                $dias[] = new Intervalo(...$instantes);
            }
        }

        return $dias;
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
}
