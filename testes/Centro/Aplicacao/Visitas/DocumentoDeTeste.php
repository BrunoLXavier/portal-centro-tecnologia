<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/** Um documento do pedido de evento sem arquivo de verdade. */
final readonly class DocumentoDeTeste implements DocumentoDoEnvio
{
    public function __construct(
        private string $nome,
        private int $bytes = 1024,
        private ?string $tipo = 'application/pdf',
        private bool $enviada = true,
        private bool $falhou = false,
        private bool $grandeDemais = false,
    ) {
    }

    public function enviada(): bool
    {
        return $this->enviada;
    }

    public function falhou(): bool
    {
        return $this->falhou;
    }

    public function grandeDemais(): bool
    {
        return $this->grandeDemais;
    }

    public function nomeOriginal(): string
    {
        return $this->nome;
    }

    public function bytes(): int
    {
        return $this->bytes;
    }

    public function tipoReal(): ?string
    {
        return $this->tipo;
    }

    public function gravarEm(string $caminho): void
    {
    }
}
