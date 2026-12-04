<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Manutencao;

use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;

/**
 * "Pedir manutenção" (RN-57 a RN-59): aberto a todos, com a armadilha e o limite de envios sem login de RN-23,
 * grava o pedido como "recebido", avisa a equipe por e-mail (RN-61) e devolve o número.
 */
final class PedirManutencao
{
    public function __construct(
        private readonly RepositorioDeManutencao $repositorio,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
        private readonly AvisarManutencao $aviso,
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
        $erros = $pedido->erros();
        if ($erros !== []) {
            return ResultadoDoPedido::invalido($erros);
        }
        $numero = $this->repositorio->gravar($pedido, $conta?->id, $agora);
        if ($conta === null) {
            $this->limitador->registrar($chaveDoEnvio, $agora);
        }
        if ($pedido->tipo !== null) {
            $this->aviso->avisar($numero, $pedido->tipo);
        }

        return ResultadoDoPedido::enviado($numero, []);
    }
}
