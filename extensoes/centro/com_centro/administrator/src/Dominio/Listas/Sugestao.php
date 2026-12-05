<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

use DateTimeImmutable;

/**
 * Texto digitado em "Não está na lista" numa visita ou no "Outro" dos dados contábeis, também do Pedido administrativo
 * (RN-148), à espera da decisão da administração (RN-04).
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
    ) {
    }
}
