<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Administrativo;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\ApagarSensiveisVencidos;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDoFinanceiro;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\AdministrativosEmMemoria;
use Testes\Centro\Apoio\RelogioParado;

final class AvisoEPrazoTest extends TestCase
{
    #[TestDox('RN-112: o endereço da equipe vale; vazio, vale o geral; os dois vazios, sem aviso')]
    public function testEnderecos(): void
    {
        $enderecos = new EnderecosDoFinanceiro('geral@exemplo.invalid', ['protocolo' => 'protocolo@exemplo.invalid']);
        self::assertSame('protocolo@exemplo.invalid', $enderecos->para(TipoAdministrativo::Correios));
        self::assertSame('geral@exemplo.invalid', $enderecos->para(TipoAdministrativo::Viagens));
        self::assertNull((new EnderecosDoFinanceiro('', []))->para(TipoAdministrativo::Malote));
    }

    #[TestDox('RN-111: sem prazo nas opções, nada se apaga; com prazo, o limite é o dia de hoje menos o prazo')]
    public function testPrazo(): void
    {
        $repositorio = new AdministrativosEmMemoria();
        $apagar = new ApagarSensiveisVencidos($repositorio, new RelogioParado('2026-12-10 03:00'));
        self::assertSame(0, $apagar->executar(null));
        self::assertNull($repositorio->limite());
        self::assertSame(1, $apagar->executar(1));
        $limite = $repositorio->limite();
        self::assertInstanceOf(DateTimeImmutable::class, $limite);
        self::assertSame('2026-12-09 03:00', $limite->format('Y-m-d H:i'));
    }
}
