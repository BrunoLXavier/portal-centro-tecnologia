<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use DateTimeImmutable;

/** Porta do que acontece no prédio num dia (RN-163). */
interface RepositorioDoDia
{
    /** @return list<CompromissoDoDia> visitas e eventos aprovados ou solicitados que ocupam o dia */
    public function visitas(DateTimeImmutable $dia): array;

    /** @return list<CompromissoDoDia> os visitantes avulsos do dia */
    public function avulsos(DateTimeImmutable $dia): array;
}
