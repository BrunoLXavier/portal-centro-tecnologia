<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** A conta logada que envia um pedido; vira o "registrado por" da visita (RN-21). */
final readonly class Conta
{
    public function __construct(public int $id)
    {
    }
}
