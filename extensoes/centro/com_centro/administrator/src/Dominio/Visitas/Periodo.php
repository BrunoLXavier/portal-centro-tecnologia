<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;

/** Datas de uma janela da agenda, inclusive as duas pontas; só a data conta, não a hora. */
final readonly class Periodo
{
    public function __construct(public DateTimeImmutable $primeiroDia, public DateTimeImmutable $ultimoDia)
    {
    }
}
