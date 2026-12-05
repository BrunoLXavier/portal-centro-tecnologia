<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/**
 * Um centro de custo ligado a uma unidade ou a um gestor (RN-135). Do gestor, vêm a unidade e a coordenação dele;
 * da unidade, a coordenação fica vazia.
 */
final readonly class LigacaoDeCentroDeCusto
{
    public function __construct(
        public int $opcaoId,
        public int $unidadeId,
        public bool $doGestor,
        public string $coordenacao = '',
    ) {
    }
}
