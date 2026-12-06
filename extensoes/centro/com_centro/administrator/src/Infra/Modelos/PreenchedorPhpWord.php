<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\PreenchedorDeModelo;
use RuntimeException;

/** Preenche o Word com o PHPWord (ADR 0011); o valor entra como texto puro, sem formatação da pessoa (RN-154). */
final class PreenchedorPhpWord implements PreenchedorDeModelo
{
    public const MARCADOR = '/^[a-z0-9_]{1,40}$/';

    public function marcadores(string $caminhoDocx): array
    {
        $achados = ModeloWord::abrir($caminhoDocx)->getVariables();

        return array_values(array_unique(array_filter(
            array_map('strval', $achados),
            static fn (string $chave): bool => preg_match(self::MARCADOR, $chave) === 1
        )));
    }

    public function preencher(string $caminhoDocx, array $valores): string
    {
        $modelo = ModeloWord::abrir($caminhoDocx);
        foreach ($this->marcadores($caminhoDocx) as $chave) {
            $modelo->setValue($chave, $this->comoTexto($valores[$chave] ?? ''));
        }
        $destino = tempnam(sys_get_temp_dir(), 'centro-modelo-');
        if ($destino === false) {
            throw new RuntimeException('Não foi possível criar o arquivo temporário do modelo.');
        }
        $modelo->saveAs($destino);

        return $destino;
    }

    /** Escapado para o XML do Word; a quebra de linha vira quebra no documento (o PHPWord troca o \n). */
    private function comoTexto(string $valor): string
    {
        $texto = str_replace(["\r\n", "\r"], "\n", $valor);

        return htmlspecialchars($texto, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
