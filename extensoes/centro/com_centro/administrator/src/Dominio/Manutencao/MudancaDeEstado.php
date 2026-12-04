<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Manutencao;

use InvalidArgumentException;

/** Uma mudança de estado pedida no painel (RN-60): o motivo vale só para "não atendido", e lá é obrigatório. */
final readonly class MudancaDeEstado
{
    private const MOTIVO_MAXIMO = 1000;

    private function __construct(public EstadoManutencao $estado, public ?string $motivo)
    {
    }

    /** @throws InvalidArgumentException sem motivo em "não atendido" */
    public static function para(EstadoManutencao $estado, string $motivo): self
    {
        $motivo = trim($motivo);
        if (!$estado->exigeMotivo()) {
            return new self($estado, null);
        }
        if ($motivo === '' || mb_strlen($motivo) > self::MOTIVO_MAXIMO) {
            throw new InvalidArgumentException('Escreva o motivo, com até 1000 caracteres; quem pediu vai ler.');
        }

        return new self($estado, $motivo);
    }
}
