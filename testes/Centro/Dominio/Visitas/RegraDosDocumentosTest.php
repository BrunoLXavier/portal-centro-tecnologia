<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\RegraDosDocumentos;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RegraDosDocumentosTest extends TestCase
{
    private const MB = RegraDosDocumentos::MEGABYTE;

    #[TestDox('RN-49: aceita PDF, imagens, Word, Excel e PowerPoint de até 10 MB')]
    public function testAceitaOsTipos(): void
    {
        foreach (array_keys(RegraDosDocumentos::TIPOS) as $tipo) {
            self::assertNull(RegraDosDocumentos::recusa($tipo, 10 * self::MB), $tipo);
        }
    }

    #[TestDox('RN-49: recusa pelo tipo real do conteúdo, inclusive quando não se lê')]
    public function testRecusaOTipo(): void
    {
        foreach (['text/plain', 'application/zip', 'image/gif', null] as $tipo) {
            self::assertSame(
                'não é PDF, imagem, Word, Excel nem PowerPoint',
                RegraDosDocumentos::recusa($tipo, self::MB),
                (string) $tipo
            );
        }
    }

    #[TestDox('RN-49, RN-118: recusa o arquivo acima do máximo, o padrão ou o da configuração')]
    public function testRecusaOTamanho(): void
    {
        self::assertSame('passa de 10 MB', RegraDosDocumentos::recusa('application/pdf', 10 * self::MB + 1));
        $doisMb = 2 * self::MB;
        self::assertSame('passa de 2 MB', RegraDosDocumentos::recusa('application/pdf', $doisMb + 1, $doisMb));
        self::assertNull(RegraDosDocumentos::recusa('application/pdf', 2 * self::MB, 2 * self::MB));
        self::assertSame('passa de 10 MB', RegraDosDocumentos::recusa('text/plain', 11 * self::MB));
    }
}
