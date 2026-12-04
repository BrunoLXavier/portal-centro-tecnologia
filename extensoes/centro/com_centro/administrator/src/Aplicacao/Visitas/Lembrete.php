<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;

/** RN-54: "Como foi …?" de um pedido realizado de quem entrou, até ele contar ou dispensar. */
final readonly class Lembrete
{
    public function __construct(
        public int $visitaId,
        public NaturezaPedido $natureza,
        public string $titulo,
        public DateTimeImmutable $realizadaEm,
    ) {
    }
}
