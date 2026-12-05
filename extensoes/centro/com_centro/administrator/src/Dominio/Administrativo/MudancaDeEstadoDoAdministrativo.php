<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

use InvalidArgumentException;

/** Uma mudança de estado pedida no painel (RN-110): o texto vale para "aguardando correção" e "não atendido". */
final readonly class MudancaDeEstadoDoAdministrativo
{
    private const TEXTO_MAXIMO = 2000;

    private function __construct(public EstadoAdministrativo $estado, public ?string $texto)
    {
    }

    /** @throws InvalidArgumentException sem o texto que o estado exige */
    public static function para(EstadoAdministrativo $estado, string $texto): self
    {
        $texto = trim($texto);
        if (!$estado->exigeTexto()) {
            return new self($estado, null);
        }
        if ($texto === '' || mb_strlen($texto) > self::TEXTO_MAXIMO) {
            throw new InvalidArgumentException('Escreva o que quem pediu precisa saber, com até 2000 caracteres.');
        }

        return new self($estado, $texto);
    }
}
