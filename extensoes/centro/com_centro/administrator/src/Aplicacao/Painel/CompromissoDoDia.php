<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Painel;

use DateTimeImmutable;

/**
 * Uma linha de "Hoje no prédio" (RN-163): visita ou evento aprovado ou solicitado, ou visitante avulso. O início é o
 * relógio de parede do prédio; quem começou num dia anterior traz "continua".
 */
final class CompromissoDoDia
{
    public function __construct(
        public readonly DateTimeImmutable $inicio,
        public readonly string $titulo,
        public readonly string $sala,
        public readonly ?string $estado,
        public readonly int $visitantes,
        public readonly string $pontoFocal,
        public readonly bool $continua = false,
    ) {
    }

    public function avulso(): bool
    {
        return $this->estado === null;
    }
}
