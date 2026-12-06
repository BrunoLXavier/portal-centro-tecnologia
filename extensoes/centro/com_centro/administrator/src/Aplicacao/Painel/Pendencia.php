<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use DateTimeImmutable;

/**
 * Quantos registros de um tipo esperam a administração e desde quando espera o mais antigo (RN-162, RN-163). O
 * destaque é o número que a página Início mostra junto: as visitas com conflito de sala e as manutenções urgentes.
 */
final class Pendencia
{
    public function __construct(
        public readonly int $quantidade,
        public readonly ?DateTimeImmutable $maisAntigo,
        public readonly int $destaque = 0,
    ) {
    }

    public function comDestaque(int $destaque): self
    {
        return new self($this->quantidade, $this->maisAntigo, $destaque);
    }
}
