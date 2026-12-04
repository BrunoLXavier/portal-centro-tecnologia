<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/** RN-14: conflito é a mesma sala, em horários que se sobrepõem, entre visitas que ocupam sala. */
final class DetectorDeConflito
{
    /**
     * @param iterable<Visita> $outras
     * @return list<Visita> as outras que conflitam com o alvo
     */
    public function conflitos(Visita $alvo, iterable $outras, EscopoDoConflito $escopo): array
    {
        if ($alvo->salaId === null || !$alvo->estado()->ocupaSala()) {
            return [];
        }
        $conflitos = [];
        foreach ($outras as $outra) {
            if ($this->conflitam($alvo, $outra, $escopo)) {
                $conflitos[] = $outra;
            }
        }

        return $conflitos;
    }

    private function conflitam(Visita $alvo, Visita $outra, EscopoDoConflito $escopo): bool
    {
        return ($alvo->id === null || $outra->id !== $alvo->id)
            && $outra->salaId === $alvo->salaId
            && $escopo->considera($outra->estado())
            && $outra->intervalo->sobrepoe($alvo->intervalo);
    }
}
