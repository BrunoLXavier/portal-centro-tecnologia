<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Pessoas;

use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CpfTest extends TestCase
{
    #[TestDox('RN-86: CPF com dígitos verificadores certos é aceito, com ou sem pontuação')]
    public function testAceitaCpfValido(): void
    {
        self::assertSame('12345678909', Cpf::deTexto('123.456.789-09')?->digitos());
        self::assertSame('123.456.789-09', Cpf::deTexto('12345678909')?->formatado());
    }

    #[TestDox('RN-86: CPF com dígito errado ou com todos os dígitos iguais é recusado')]
    public function testRecusaCpfInvalido(): void
    {
        self::assertNull(Cpf::deTexto('123.456.789-00'));
        self::assertNull(Cpf::deTexto('111.111.111-11'));
    }

    #[TestDox('RN-90: fora da ficha, o CPF aparece só com os dois últimos dígitos')]
    public function testMascara(): void
    {
        self::assertSame('09', Cpf::deTexto('123.456.789-09')?->finais());
        self::assertStringEndsWith('09', Cpf::mascaraDosFinais('09'));
        self::assertStringNotContainsString('123', Cpf::mascaraDosFinais('09'));
    }
}
