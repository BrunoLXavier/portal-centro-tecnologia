<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateInterval;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/**
 * RN-101: apaga o CPF e o telefone dos visitantes de pedidos (e dos avulsos) terminados há mais dias que o prazo das
 * opções, como RN-93 faz no acesso. Sem prazo, não apaga nada.
 */
final class ApagarDadosDosVisitantes
{
    public function __construct(
        private readonly RepositorioDeVisitantes $repositorio,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return int quantos visitantes tiveram os dados apagados */
    public function executar(?int $dias): int
    {
        if ($dias === null || $dias < 1) {
            return 0;
        }
        $agora = $this->relogio->agora();
        // O fim do pedido é relógio de parede do prédio: o limite também (seção 15 do AGENTS.md).
        $limite = new \DateTimeImmutable($agora->sub(new DateInterval("P{$dias}D"))->format('Y-m-d H:i:s'));

        return $this->repositorio->apagarDadosVencidos($limite, $agora);
    }
}
