<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Manutencao;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjusteDoEnvio;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\SolicitarManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Listas\OrigemDaSugestao;

/**
 * "Pedir manutenção" (RN-57 a RN-59): aberto a todos, com a armadilha e o limite de envios sem login de RN-23,
 * grava o pedido como "recebido", avisa a equipe por e-mail (RN-61) e devolve o número. Segue a configuração do
 * formulário (RN-114, RN-120): o campo desligado não grava, nem forjado.
 */
final class PedirManutencao
{
    public function __construct(
        private readonly RepositorioDeManutencao $repositorio,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly AvisarManutencao $aviso,
        private readonly ?ConsultarConfiguracao $configuracao = null,
        private readonly ?RespostasOutro $outros = null,
    ) {
    }

    public function executar(PedidoDeManutencao $pedido, ?Conta $conta, string $chaveDoEnvio): ResultadoDoPedido
    {
        // O robô recebe a mesma confirmação de quem enviou, para não aprender a desviar (RN-23).
        if ($pedido->caiuNaArmadilha) {
            return ResultadoDoPedido::enviado(null, []);
        }
        $agora = $this->relogio->agora();
        if ($conta === null && !$this->limitador->permite($chaveDoEnvio, $agora)) {
            return ResultadoDoPedido::bloqueado();
        }
        $ajuste = AjusteDoEnvio::de($this->configuracao, SolicitarManutencao::CHAVE);
        $pedido = new PedidoDeManutencao($ajuste->semDesligados($pedido->campos));
        $erros = $ajuste->erros($pedido->erros(), $pedido->campos);
        if ($erros !== []) {
            return ResultadoDoPedido::invalido($erros);
        }
        $numero = $this->repositorio->gravar($pedido, $conta?->id, $agora);
        // RN-179: o cargo "Outro" fica com o pedido e vira sugestão.
        $origem = new OrigemDaSugestao(SolicitarManutencao::CHAVE, $numero);
        $this->outros?->guardar($origem, $pedido->solicitante->outros->respostas(), $agora);
        if ($conta === null) {
            $this->limitador->registrar($chaveDoEnvio, $agora);
        }
        if ($pedido->tipo !== null) {
            $this->aviso->avisar($numero, $pedido->tipo);
        }

        return ResultadoDoPedido::enviado($numero, []);
    }
}
