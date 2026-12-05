<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitantes;

use Firjan\Component\Centro\Administrator\Dominio\Visitantes\CodigoDeCorrecao;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CodigoDeCorrecaoTest extends TestCase
{
    #[TestDox('RN-100: o código tem 8 caracteres em dois grupos e o site guarda só o resumo')]
    public function testCodigoEResumo(): void
    {
        $codigo = CodigoDeCorrecao::novo();
        self::assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/', $codigo);
        $resumo = CodigoDeCorrecao::resumo($codigo);
        self::assertStringNotContainsString(str_replace('-', '', $codigo), $resumo);
    }

    #[TestDox('RN-100: o código vale em minúsculas e com espaço; outro código não vale')]
    public function testConfere(): void
    {
        $resumo = CodigoDeCorrecao::resumo('K7QM-2XPA');
        self::assertTrue(CodigoDeCorrecao::confere(' k7qm 2xpa ', $resumo));
        self::assertFalse(CodigoDeCorrecao::confere('K7QM-2XPB', $resumo));
    }
}
