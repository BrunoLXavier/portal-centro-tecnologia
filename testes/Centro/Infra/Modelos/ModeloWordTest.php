<?php

declare(strict_types=1);

namespace Testes\Centro\Infra\Modelos;

use Firjan\Component\Centro\Administrator\Infra\Modelos\ModeloWord;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

final class ModeloWordTest extends TestCase
{
    #[TestDox('RN-153: junta o marcador que a formatação do Word quebrou')]
    public function testJuntaMarcadorQuebrado(): void
    {
        $xml = '<w:t>{</w:t></w:r><w:r><w:t>{nome</w:t></w:r><w:r><w:t>}}</w:t>';
        self::assertSame('<w:t>{{nome}}</w:t>', self::consertar($xml));
    }

    #[TestDox('RN-153: não junta o identificador do Word, entre chaves, com o marcador seguinte')]
    public function testIdentificadorDoWord(): void
    {
        $xml = '<o:signatureline id="{28A0-1B}"/><w:t>{{nome}}</w:t>';
        self::assertSame($xml, self::consertar($xml));
    }

    #[TestDox('RN-153: Word sem settings.xml (o PHPWord passa false) segue sem erro')]
    public function testSemSettings(): void
    {
        self::assertFalse(self::consertar(false));
    }

    private static function consertar(string|false $parte): string|false
    {
        $modelo = (new ReflectionClass(ModeloWord::class))->newInstanceWithoutConstructor();
        $metodo = (new ReflectionClass(ModeloWord::class))->getMethod('fixBrokenMacros');

        return $metodo->invoke($modelo, $parte);
    }
}
