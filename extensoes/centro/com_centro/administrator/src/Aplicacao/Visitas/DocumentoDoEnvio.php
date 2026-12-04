<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** Porta de um documento que chega com o pedido de evento (RN-49), no molde da foto da notícia. */
interface DocumentoDoEnvio
{
    public function enviada(): bool;

    /** O envio do navegador falhou, inclusive por passar do limite do servidor. */
    public function falhou(): bool;

    /** O navegador mandou mais do que o servidor aceita num arquivo. */
    public function grandeDemais(): bool;

    public function nomeOriginal(): string;

    public function bytes(): int;

    /** O tipo pelo conteúdo do arquivo (MIME), nunca pelo nome; nulo quando não se lê. */
    public function tipoReal(): ?string;

    /** Copia o arquivo para o caminho absoluto dado. */
    public function gravarEm(string $caminho): void;
}
