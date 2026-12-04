<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

use DateTimeImmutable;

/** Mensagem da conversa do chamado (RN-ACH-09). */
final class Comentario
{
    public function __construct(
        public readonly int $autorId,
        public readonly string $texto,
        public readonly DateTimeImmutable $quando
    ) {
        if (trim($texto) === '') {
            throw new RegistroInvalido('comentario_vazio');
        }
    }
}
