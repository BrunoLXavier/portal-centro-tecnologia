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
    public const MEGABYTE = 1024 * 1024;
    public const MAXIMO_DE_BYTES = 10 * self::MEGABYTE;

    /** Tipo real aceito e a extensão com que o arquivo é guardado. */
    public const TIPOS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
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
            return 'não é PDF nem imagem';
        }

        return null;
    }

    public static function passaDe(int $maximo): string
    {
        return 'passa de ' . intdiv($maximo, self::MEGABYTE) . ' MB';
    }
}
