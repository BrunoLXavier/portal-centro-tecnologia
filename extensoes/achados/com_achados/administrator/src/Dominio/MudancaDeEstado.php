<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

use DateTimeImmutable;

/** RN-ACH-08: entrada do histórico, que só cresce: quem mudou, quando, de qual para qual estado e o comentário. */
final class MudancaDeEstado
{
    public function __construct(
        public readonly ?EstadoAchado $de,
        public readonly EstadoAchado $para,
        public readonly int $autorId,
        public readonly ?string $comentario,
        public readonly DateTimeImmutable $quando
    ) {
    }
}
