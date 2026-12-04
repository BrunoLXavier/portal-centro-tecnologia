<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/**
 * RN-49: documentos do evento. Até 5 arquivos de até 10 MB, em PDF, JPEG, PNG, WebP, DOCX, XLSX ou PPTX, conferidos
 * pelo tipo real do conteúdo, não pelo nome.
 */
final class RegraDosDocumentos
{
    public const MAXIMO_DE_ARQUIVOS = 5;
    public const MAXIMO_DE_BYTES = 10 * 1024 * 1024;

    /** Tipo real aceito e a extensão com que o arquivo é guardado. */
    public const TIPOS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
    ];

    /** @return ?string o motivo da recusa de um arquivo; nulo quando ele pode ser guardado */
    public static function recusa(?string $tipoReal, int $bytes): ?string
    {
        if ($bytes > self::MAXIMO_DE_BYTES) {
            return 'passa de 10 MB';
        }
        if ($tipoReal === null || !isset(self::TIPOS[$tipoReal])) {
            return 'não é PDF, imagem, Word, Excel nem PowerPoint';
        }

        return null;
    }
}
