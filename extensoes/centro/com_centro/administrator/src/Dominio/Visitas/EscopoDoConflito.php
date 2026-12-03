<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/** Quais visitas entram no aviso de conflito: o site só vê as aprovadas (RN-15); a administração, todas que ocupam sala (RN-16). */
enum EscopoDoConflito
{
    case SoAprovadas;
    case SolicitadasEAprovadas;

    public function considera(EstadoVisita $estado): bool
    {
        return match ($this) {
            self::SoAprovadas => $estado === EstadoVisita::Aprovada,
            self::SolicitadasEAprovadas => $estado->ocupaSala(),
        };
    }
}
