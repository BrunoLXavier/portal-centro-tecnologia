<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Formatos;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Cep;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Placa;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\Telefone;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\ValorEmReais;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class FormatosTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function telefonesValidos(): array
    {
        return [
            'celular só dígitos' => ['21999990000', '(21) 99999-0000'],
            'fixo com pontuação' => ['(21) 3333-4444', '(21) 3333-4444'],
            'internacional' => ['+44  20 7946 0000', '+44 20 7946 0000'],
        ];
    }

    #[TestDox('RN-136: telefone válido é gravado no formato $esperado')]
    #[DataProvider('telefonesValidos')]
    public function testTelefoneValido(string $digitado, string $esperado): void
    {
        self::assertSame($esperado, Telefone::deTexto($digitado)?->formatado());
    }

    #[TestDox('RN-136: telefone com letras, poucos ou muitos dígitos é recusado')]
    public function testTelefoneInvalido(): void
    {
        foreach (['21 9999', 'ramal 123', '219999900001', '+44 12', '+1 2345 6789 0123 4567'] as $texto) {
            self::assertNull(Telefone::deTexto($texto), $texto);
        }
    }

    #[TestDox('RN-136: CEP com ou sem hífen vira 00000-000; outro formato é recusado')]
    public function testCep(): void
    {
        self::assertSame('20000-123', Cep::deTexto('20000123')?->formatado());
        self::assertSame('20000-123', Cep::deTexto(' 20000-123 ')?->formatado());
        self::assertNull(Cep::deTexto('2000-0123'));
    }

    #[TestDox('RN-136: valor em reais aceita milhares e centavos e é guardado com ponto e duas casas')]
    public function testValorValido(): void
    {
        self::assertSame('1250.00', ValorEmReais::deTexto('R$ 1.250,00')?->decimal());
        self::assertSame('10.50', ValorEmReais::deTexto('10,5')?->decimal());
        self::assertSame('999999999999.00', ValorEmReais::deTexto('999999999999')?->decimal());
    }

    #[TestDox('RN-136: valor zero, negativo, enorme ou com ponto decimal é recusado')]
    public function testValorInvalido(): void
    {
        foreach (['0', '0,00', '-5', '1000000000000', '12.5', 'abc'] as $texto) {
            self::assertNull(ValorEmReais::deTexto($texto), $texto);
        }
    }

    #[TestDox('RN-136: placas antigas e do Mercosul, uma por linha, com o modelo depois')]
    public function testPlacas(): void
    {
        self::assertSame("ABC-1234 Gol\nABC1D23 Onix", Placa::linhas("abc1234 Gol\n\n abc1d23 Onix"));
        self::assertNull(Placa::linhas('Gol prata'));
        self::assertNull(Placa::linhas(''));
    }
}
