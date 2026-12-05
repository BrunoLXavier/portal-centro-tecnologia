<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Acesso;

/**
 * RN-89: o de acordo do gestor e do especialista. Até 5 arquivos de até 10 MB, em PDF ou imagem, conferidos pelo
 * tipo real do conteúdo, não pelo nome.
 */
final class RegraDoDeAcordo
{
    public const MAXIMO_DE_ARQUIVOS = 5;
    public const MAXIMO_DE_BYTES = 10 * 1024 * 1024;

    /** Tipo real aceito e a extensão com que o arquivo é guardado. */
    public const TIPOS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /** @return ?string o motivo da recusa de um arquivo; nulo quando ele pode ser guardado */
    public static function recusa(?string $tipoReal, int $bytes): ?string
    {
        if ($bytes > self::MAXIMO_DE_BYTES) {
            return 'passa de 10 MB';
        }
        if ($tipoReal === null || !isset(self::TIPOS[$tipoReal])) {
            return 'não é PDF nem imagem';
        }

        return null;
    }
}
