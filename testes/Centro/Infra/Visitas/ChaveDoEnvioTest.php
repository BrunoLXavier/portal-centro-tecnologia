<?php

declare(strict_types=1);

namespace Testes\Centro\Infra\Visitas;

use Firjan\Component\Centro\Administrator\Infra\Visitas\ChaveDoEnvio;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ChaveDoEnvioTest extends TestCase
{
    private const IP = '10.0.0.7';
    private const SEGREDO = 'segredo-de-teste';

    #[TestDox('RN-23: outro cookie no mesmo IP dá outra chave (ponto 4)')]
    public function testOutroCookieMesmoIp(): void
    {
        $um = ChaveDoEnvio::calcular(self::IP, str_repeat('a', 32), self::SEGREDO);
        $outro = ChaveDoEnvio::calcular(self::IP, str_repeat('b', 32), self::SEGREDO);
        self::assertNotSame($um, $outro);
        self::assertSame($um, ChaveDoEnvio::calcular(self::IP, str_repeat('a', 32), self::SEGREDO));
    }

    #[TestDox('RN-23: sem cookie válido, todos os envios do IP caem na mesma chave')]
    public function testSemCookie(): void
    {
        $vazio = ChaveDoEnvio::calcular(self::IP, '', self::SEGREDO);
        self::assertSame($vazio, ChaveDoEnvio::calcular(self::IP, 'inventado', self::SEGREDO));
        self::assertNotSame($vazio, ChaveDoEnvio::calcular('10.0.0.8', '', self::SEGREDO));
    }

    #[TestDox('RN-23: a chave tem 64 caracteres, não mostra o IP e muda com o segredo do site')]
    public function testChaveEmbaralhada(): void
    {
        $chave = ChaveDoEnvio::calcular(self::IP, str_repeat('a', 32), self::SEGREDO);
        self::assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $chave);
        self::assertStringNotContainsString(self::IP, $chave);
        self::assertNotSame($chave, ChaveDoEnvio::calcular(self::IP, str_repeat('a', 32), 'outro-segredo'));
    }

    #[TestDox('RN-23: o cookie novo é aleatório e passa na conferência de formato')]
    public function testNovoCookie(): void
    {
        $cookie = ChaveDoEnvio::novoCookie();
        self::assertTrue(ChaveDoEnvio::cookieValido($cookie));
        self::assertNotSame($cookie, ChaveDoEnvio::novoCookie());
        self::assertFalse(ChaveDoEnvio::cookieValido(strtoupper($cookie)));
    }
}
