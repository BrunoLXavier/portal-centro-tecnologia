<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/**
 * A conta logada que envia um pedido; vira o "registrado por" da visita (RN-21). Quem tem o cargo Gerente no perfil
 * pode pedir uma sala já ocupada, e a administração decide (chamado 22).
 */
final readonly class Conta
{
    private const CARGO_GERENTE = 'gerente';

    public bool $ehGerente;

    public function __construct(public int $id, ?string $cargo = null)
    {
        $this->ehGerente = $cargo !== null && mb_strtolower(trim($cargo)) === self::CARGO_GERENTE;
    }
}
