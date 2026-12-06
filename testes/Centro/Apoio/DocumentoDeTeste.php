<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/** Um PDF do envio, só com o nome (RN-155). */
final class DocumentoDeTeste implements DocumentoDoEnvio
{
    public function __construct(private readonly string $nome)
    {
    }

    public function enviada(): bool
    {
        return true;
    }

    public function falhou(): bool
    {
        return false;
    }

    public function grandeDemais(): bool
    {
        return false;
    }

    public function nomeOriginal(): string
    {
        return $this->nome;
    }

    public function bytes(): int
    {
        return 1;
    }

    public function tipoReal(): string
    {
        return 'application/pdf';
    }

    public function gravarEm(string $caminho): void
    {
    }
}
