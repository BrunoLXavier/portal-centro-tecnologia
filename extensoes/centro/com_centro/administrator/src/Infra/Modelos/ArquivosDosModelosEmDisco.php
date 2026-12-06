<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ArquivosDosModelos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Infra\Visitas\AnexosEmDisco;
use RuntimeException;
use ZipArchive;

/**
 * Word dos modelos em centro-documentos/modelos/ e PDFs gerados em centro-documentos/modelos-gerados/AAAA-MM/, com
 * nome aleatório e fora de /var/www/html: só saem pelo painel ou pelas tarefas do site que conferem quem pede.
 */
final class ArquivosDosModelosEmDisco implements ArquivosDosModelos
{
    public function __construct(private readonly string $pasta = AnexosEmDisco::PASTA)
    {
    }

    public function ehWord(string $caminhoTemporario): bool
    {
        $zip = new ZipArchive();
        if ($zip->open($caminhoTemporario, ZipArchive::RDONLY) !== true) {
            return false;
        }
        $ehWord = $zip->locateName('word/document.xml') !== false && $zip->locateName('[Content_Types].xml') !== false;
        $zip->close();

        return $ehWord;
    }

    public function guardarWord(string $caminhoTemporario): string
    {
        $relativo = 'modelos/' . bin2hex(random_bytes(16)) . '.docx';
        $this->pastaDe($relativo);
        if (!copy($caminhoTemporario, $this->pasta . '/' . $relativo)) {
            throw new RuntimeException('Falha ao guardar o Word do modelo.');
        }

        return $relativo;
    }

    public function guardarPdf(string $bytes): string
    {
        $relativo = 'modelos-gerados/' . date('Y-m') . '/' . bin2hex(random_bytes(16)) . '.pdf';
        $this->pastaDe($relativo);
        if (file_put_contents($this->pasta . '/' . $relativo, $bytes) === false) {
            throw new RuntimeException('Falha ao guardar o PDF gerado.');
        }

        return $relativo;
    }

    public function caminho(string $relativo): ?string
    {
        // Só nomes que este adaptador cria: sem "..", sem caminho absoluto.
        if (preg_match('#^modelos(-gerados/\d{4}-\d{2})?/[0-9a-f]{32}\.(docx|pdf)$#', $relativo) !== 1) {
            return null;
        }
        $caminho = $this->pasta . '/' . $relativo;

        return is_file($caminho) ? $caminho : null;
    }

    public function apagar(string $relativo): void
    {
        $caminho = $this->caminho($relativo);
        if ($caminho !== null) {
            unlink($caminho);
        }
    }

    public function paraOEnvio(string $relativo, string $nome): ?DocumentoDoEnvio
    {
        $caminho = str_ends_with($relativo, '.pdf') ? $this->caminho($relativo) : null;

        return $caminho === null ? null : new PdfGerado($caminho, $nome);
    }

    private function pastaDe(string $relativo): void
    {
        $pasta = dirname($this->pasta . '/' . $relativo);
        if (!is_dir($pasta) && !mkdir($pasta, 0750, true)) {
            throw new RuntimeException('Falha ao criar a pasta dos modelos.');
        }
    }
}
