<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/** RN-140: uma coordenação de uma unidade (nula enquanto a administração não escolhe), com os ids dos gestores. */
final readonly class Coordenacao
{
    /** @param list<int> $gestores */
    public function __construct(
        public int $id,
        public ?int $unidadeId,
        public string $nome,
        public array $gestores = [],
    ) {
    }
}
