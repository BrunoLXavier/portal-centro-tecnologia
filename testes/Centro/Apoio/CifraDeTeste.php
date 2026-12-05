<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use Firjan\Component\Centro\Administrator\Aplicacao\Cifra\Cifra;

/** Cifra falsa e previsível, só para os testes: marca o texto em vez de cifrá-lo. */
final class CifraDeTeste implements Cifra
{
    public function __construct(private readonly bool $disponivel = true)
    {
    }

    public function disponivel(): bool
    {
        return $this->disponivel;
    }

    public function cifrar(string $claro): string
    {
        return 'cifrado:' . base64_encode($claro);
    }

    public function decifrar(string $guardado): ?string
    {
        return str_starts_with($guardado, 'cifrado:') ? (string) base64_decode(substr($guardado, 8), true) : null;
    }

    public function resumo(string $claro): string
    {
        return hash('sha256', $claro);
    }
}
