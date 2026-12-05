<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

use DateTimeImmutable;

/** O que a administração mudou num campo, ou só a ordem de um bloco quando $campo é nulo (RN-114). */
final readonly class Ajuste
{
    public function __construct(
        public string $bloco,
        public ?string $campo,
        public ?string $rotulo,
        public ?string $ajuda,
        public ?bool $aparece,
        public ?bool $obrigatorio,
        public ?Limites $limites,
        public ?int $ordem,
        public DateTimeImmutable $alteradoEm,
        public int $alteradoPor,
    ) {
    }
}
