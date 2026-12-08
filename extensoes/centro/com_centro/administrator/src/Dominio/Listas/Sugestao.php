<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

use DateTimeImmutable;

/**
 * Texto digitado no "Outro" de uma lista num pedido (RN-179, RN-148) ou em "Não está na lista" numa visita de antes, à
 * espera da decisão da administração (RN-04). A origem diz de que pedido veio (RF-78); visitaId fica para a decisão
 * apontar a visita para a opção, como antes.
 */
final class Sugestao
{
    public function __construct(
        public readonly int $id,
        public readonly Lista $lista,
        public readonly string $texto,
        public readonly ?int $visitaId,
        public readonly DateTimeImmutable $recebidaEm,
        public readonly ?int $administrativoId = null,
        public readonly ?OrigemDaSugestao $origem = null,
    ) {
    }
}
