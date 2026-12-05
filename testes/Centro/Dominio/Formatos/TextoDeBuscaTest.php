<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Formatos;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\TextoDeBusca;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class TextoDeBuscaTest extends TestCase
{
    #[TestDox('RN-143: a busca ignora acento, maiúsculas e espaços repetidos')]
    public function testSemAcentoEMaiusculas(): void
    {
        self::assertSame('coordenacao de inovacao', TextoDeBusca::de('  Coordenação   de INOVAÇÃO '));
        self::assertTrue(TextoDeBusca::aparece(TextoDeBusca::de('INOVAÇAO'), 'Outro', 'Gerência de Inovação'));
        self::assertFalse(TextoDeBusca::aparece(TextoDeBusca::de('qualidade'), 'Gerência de Inovação'));
    }

    #[TestDox('RN-143: sem termo, tudo aparece')]
    public function testTermoVazio(): void
    {
        self::assertTrue(TextoDeBusca::aparece(TextoDeBusca::de('   '), 'Qualquer nome'));
        self::assertTrue(TextoDeBusca::aparece(''));
    }
}
