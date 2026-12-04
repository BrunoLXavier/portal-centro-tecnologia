<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;
use InvalidArgumentException;

/** Período de uma visita, semiaberto: o fim não faz parte dele. */
final readonly class Intervalo
{
    /** @throws InvalidArgumentException quando o fim não vem depois do início (RN-13) */
    public function __construct(public DateTimeImmutable $inicio, public DateTimeImmutable $fim)
    {
        if ($fim <= $inicio) {
            throw new InvalidArgumentException('O fim precisa vir depois do início.');
        }
    }

    /** Uma visita que termina às 10h e outra que começa às 10h não se sobrepõem. */
    public function sobrepoe(self $outro): bool
    {
        return $this->inicio < $outro->fim && $outro->inicio < $this->fim;
    }

    public function contem(DateTimeImmutable $instante): bool
    {
        return $this->inicio <= $instante && $instante < $this->fim;
    }
}
