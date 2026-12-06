<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/** Os Word dos modelos e os PDFs gerados, fora da pasta pública (ADR 0011). Caminhos relativos à pasta da guarda. */
interface ArquivosDosModelos
{
    /** RN-153: um .docx de verdade (um zip com word/document.xml), não só pelo nome. */
    public function ehWord(string $caminhoTemporario): bool;

    /** Copia o Word enviado para a guarda e devolve o caminho relativo. */
    public function guardarWord(string $caminhoTemporario): string;

    /** Grava os bytes do PDF gerado e devolve o caminho relativo. */
    public function guardarPdf(string $bytes): string;

    /** O caminho absoluto, para ler ou mandar ao navegador; null quando o arquivo não existe. */
    public function caminho(string $relativo): ?string;

    public function apagar(string $relativo): void;

    /** O PDF gerado como um arquivo do envio, com o nome dado; null quando o arquivo não existe (RN-155). */
    public function paraOEnvio(string $relativo, string $nome): ?DocumentoDoEnvio;
}
