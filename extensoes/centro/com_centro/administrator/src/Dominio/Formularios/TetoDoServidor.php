<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** O que o PHP do servidor aceita em anexos (RN-118): por arquivo e por envio. */
final readonly class TetoDoServidor
{
    public const BYTES_POR_MEGABYTE = 1024 * 1024;

    public function __construct(public int $bytesPorArquivo, public int $bytesPorEnvio)
    {
    }

    public function megabytesPorArquivo(): int
    {
        return intdiv($this->bytesPorArquivo, self::BYTES_POR_MEGABYTE);
    }

    public function megabytesPorEnvio(): int
    {
        return intdiv($this->bytesPorEnvio, self::BYTES_POR_MEGABYTE);
    }
}
