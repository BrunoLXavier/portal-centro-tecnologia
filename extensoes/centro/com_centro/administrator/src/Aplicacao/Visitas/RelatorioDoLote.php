<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

final readonly class RelatorioDoLote
{
    /** @param array<int, string> $naoMudaram o motivo, por ID da visita */
    public function __construct(public int $mudaram, public array $naoMudaram)
    {
    }
}
