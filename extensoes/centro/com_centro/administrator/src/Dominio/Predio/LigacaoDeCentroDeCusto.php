<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/**
 * Um centro de custo ligado a uma unidade ou a uma coordenação (RN-135). Da coordenação, vem também a unidade dela
 * (nula quando a coordenação ainda não tem unidade); da unidade, a coordenação fica nula.
 */
final readonly class LigacaoDeCentroDeCusto
{
    public function __construct(
        public int $opcaoId,
        public ?int $unidadeId,
        public ?int $coordenacaoId = null,
    ) {
    }
}
