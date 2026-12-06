<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

/** De onde um marcador pode tirar o valor (RN-153): "solicitante.<campo>" ou "formulario.<campo>"; rótulo em idioma. */
final readonly class OrigemPossivel
{
    public const SOLICITANTE = 'solicitante';
    public const FORMULARIO = 'formulario';

    public function __construct(public string $valor, public string $rotulo)
    {
    }

    public function doSolicitante(): bool
    {
        return str_starts_with($this->valor, self::SOLICITANTE . '.');
    }

    public function campo(): string
    {
        return explode('.', $this->valor, 2)[1] ?? '';
    }
}
