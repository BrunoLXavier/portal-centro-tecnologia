<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use DateTimeImmutable;

/** Quantos registros de um tipo esperam a administração e desde quando espera o mais antigo (RN-162, RN-163). */
final class Pendencia
{
    public function __construct(
        public readonly int $quantidade,
        public readonly ?DateTimeImmutable $maisAntigo,
    ) {
    }
}
