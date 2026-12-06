<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/** "Hoje no prédio" (RN-163): visitas, eventos e avulsos do dia, em ordem de horário. */
final class ConsultarHojeNoPredio
{
    public function __construct(
        private readonly RepositorioDoDia $repositorio,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return list<CompromissoDoDia> */
    public function executar(): array
    {
        $hoje = $this->relogio->agora();
        $compromissos = [...$this->repositorio->visitas($hoje), ...$this->repositorio->avulsos($hoje)];
        usort(
            $compromissos,
            static fn (CompromissoDoDia $a, CompromissoDoDia $b): int => $a->inicio <=> $b->inicio
        );

        return $compromissos;
    }
}
