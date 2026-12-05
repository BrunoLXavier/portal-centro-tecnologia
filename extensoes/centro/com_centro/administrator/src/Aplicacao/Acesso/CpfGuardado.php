<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Acesso;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;

/** O CPF como vai para o banco (ADR 0007): cifrado, o resumo da busca e os dois últimos dígitos; nulos sem CPF. */
final readonly class CpfGuardado
{
    private function __construct(public ?string $cifrado, public ?string $resumo, public ?string $finais)
    {
    }

    public static function de(?Cpf $cpf, Cifra $cifra): self
    {
        if ($cpf === null) {
            return new self(null, null, null);
        }

        return new self($cifra->cifrar($cpf->digitos()), $cifra->resumo($cpf->digitos()), $cpf->finais());
    }
}
