<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ArquivosDosModelos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/** Guarda falsa dos Word e PDFs (ADR 0011): só anota nomes; o envio devolve o nome dado ao arquivo. */
final class ArquivosDosModelosEmMemoria implements ArquivosDosModelos
{
    /** @var array<string, string> */
    public array $pdfs = [];

    public function ehWord(string $caminhoTemporario): bool
    {
        return true;
    }

    public function guardarWord(string $caminhoTemporario): string
    {
        return 'modelos/word.docx';
    }

    public function guardarPdf(string $bytes): string
    {
        $relativo = 'gerados/' . (count($this->pdfs) + 1) . '.pdf';
        $this->pdfs[$relativo] = $bytes;

        return $relativo;
    }

    public function caminho(string $relativo): string
    {
        return '/guarda/' . $relativo;
    }

    public function apagar(string $relativo): void
    {
        unset($this->pdfs[$relativo]);
    }

    public function paraOEnvio(string $relativo, string $nome): DocumentoDoEnvio
    {
        return new DocumentoDeTeste($nome);
    }
}
