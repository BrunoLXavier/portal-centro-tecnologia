<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ApagarValoresDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;

/** RN-12: a tarefa agendada passa a realizada toda visita aprovada cujo fim já chegou. */
final class MarcarRealizadas
{
    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly ?ApagarValoresDoPedido $apagarValores = null,
    ) {
    }

    /** @return int quantas visitas passaram a realizada */
    public function executar(DateTimeImmutable $agora): int
    {
        $terminadas = $this->repositorio->aprovadasTerminadasAte($agora);
        foreach ($terminadas as $visita) {
            $visita->mudarEstado(EstadoVisita::Realizada, null);
            $this->repositorio->gravarEstado($visita);
            $this->apagarValores?->executar(FimDoPedido::EVENTO, (int) $visita->id, EstadoVisita::Realizada->value);
        }

        return count($terminadas);
    }
}
