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
    public const MEGABYTE = 1024 * 1024;
    public const MAXIMO_DE_BYTES = 10 * self::MEGABYTE;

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

    /**
     * @param int $maximo os bytes por arquivo; a configuração do formulário pode mudar o padrão (RN-118)
     * @return ?string o motivo da recusa de um arquivo; nulo quando ele pode ser guardado
     */
    public static function recusa(?string $tipoReal, int $bytes, int $maximo = self::MAXIMO_DE_BYTES): ?string
    {
        if ($bytes > $maximo) {
            return self::passaDe($maximo);
        }
        if ($tipoReal === null || !isset(self::TIPOS[$tipoReal])) {
            return 'não é PDF, imagem, Word, Excel nem PowerPoint';
        }

        return null;
    }

    public static function passaDe(int $maximo): string
    {
        return 'passa de ' . intdiv($maximo, self::MEGABYTE) . ' MB';
    }
}
