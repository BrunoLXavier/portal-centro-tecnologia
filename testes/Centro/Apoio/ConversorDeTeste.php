<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ConversaoFalhou;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ConversorDePdf;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\PreenchedorDeModelo;

/**
 * Preenchedor e conversor falsos (ADR 0011): o "PDF" é o texto dos valores, com duas páginas; com $falhar, a
 * conversão falha como o conversor fora do ar.
 */
final class ConversorDeTeste implements ConversorDePdf, PreenchedorDeModelo
{
    /** @var array<string, string> os valores do último preencher */
    public array $valores = [];

    public int $conversoes = 0;

    public function __construct(private readonly bool $falhar = false)
    {
    }

    public function marcadores(string $caminhoDocx): array
    {
        return [];
    }

    public function preencher(string $caminhoDocx, array $valores): string
    {
        $this->valores = $valores;

        return '/tmp/inexistente-' . bin2hex(random_bytes(4)) . '.docx';
    }

    public function disponivel(): bool
    {
        return !$this->falhar;
    }

    public function converter(string $caminhoDocx): string
    {
        if ($this->falhar) {
            throw new ConversaoFalhou('fora do ar');
        }
        $this->conversoes++;

        return '%PDF /Type /Pages /Type /Page /Type /Page ' . implode('|', $this->valores);
    }
}
