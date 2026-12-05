<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

use DateTimeImmutable;

/** O texto que a administração pôs no lugar do padrão (RN-121); sem ajuste, vale o padrão. */
final readonly class TextoAjustado
{
    public function __construct(
        public string $chave,
        public string $texto,
        public DateTimeImmutable $alteradoEm,
        public int $alteradoPor,
    ) {
    }
}
