<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * RN-109: anexos do pedido administrativo, até 10 MB cada, em PDF, imagem ou Office, conferidos pelo tipo real do
 * conteúdo, não pelo nome. O máximo de arquivos é de cada campo (CampoDeAnexo).
 */
final class RegraDosAnexos
{
    public const MAXIMO_DE_BYTES = 10 * 1024 * 1024;

    /** Tipo real aceito e a extensão com que o arquivo é guardado e baixado. */
    public const TIPOS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/msword' => 'doc',
        'application/vnd.ms-excel' => 'xls',
        'application/vnd.ms-powerpoint' => 'ppt',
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
            return 'não é PDF, imagem nem documento do Office';
        }

        return null;
    }
}
