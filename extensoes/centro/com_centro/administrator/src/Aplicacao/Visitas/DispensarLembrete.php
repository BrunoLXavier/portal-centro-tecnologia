<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** RN-54: "Dispensar" tira o lembrete; só a dona do pedido pode, mesmo com o ID trocado no endereço. */
final class DispensarLembrete
{
    public function __construct(
        private readonly RepositorioDeLembretes $repositorio,
        private readonly Relogio $relogio,
    ) {
    }

    public function executar(int $contaId, int $visitaId): bool
    {
        if ($contaId <= 0 || $visitaId <= 0) {
            return false;
        }

        return $this->repositorio->dispensar($contaId, $visitaId, $this->relogio->agora());
    }
}
