<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use DateInterval;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/**
 * RN-111: apaga os campos sensíveis (cifrados) dos pedidos concluídos ou não atendidos há mais dias que o prazo das
 * opções, como RN-93 no acesso. O resto do pedido e os anexos ficam. Sem prazo, não apaga nada.
 */
final class ApagarSensiveisVencidos
{
    public function __construct(
        private readonly RepositorioDeAdministrativos $repositorio,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return int quantos pedidos tiveram os dados apagados */
    public function executar(?int $dias): int
    {
        if ($dias === null || $dias < 1) {
            return 0;
        }
        $agora = $this->relogio->agora();

        return $this->repositorio->apagarSensiveis($agora->sub(new DateInterval("P{$dias}D")), $agora);
    }
}
