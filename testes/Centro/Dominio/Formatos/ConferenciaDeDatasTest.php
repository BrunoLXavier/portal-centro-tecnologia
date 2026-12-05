<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Formatos;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Formatos\ConferenciaDeDatas;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ConferenciaDeDatasTest extends TestCase
{
    private DateTimeImmutable $hoje;

    protected function setUp(): void
    {
        $this->hoje = new DateTimeImmutable('2026-12-05');
    }

    #[TestDox('RN-138: viagem com datas coerentes não tem erro')]
    public function testDatasCoerentes(): void
    {
        self::assertSame([], ConferenciaDeDatas::erros([
            'data_ida' => '2026-12-05', 'data_volta' => '2026-12-10',
            'passaporte_validade' => '2027-01-01', 'nascimento' => '1990-01-01',
        ], $this->hoje));
    }

    #[TestDox('RN-138: recusa ida no passado, volta antes da ida, passaporte vencendo antes e nascimento no futuro')]
    public function testDatasImpossiveis(): void
    {
        $erros = ConferenciaDeDatas::erros([
            'data_ida' => '2026-12-04', 'data_volta' => '2026-12-01',
            'passaporte_validade' => '2026-11-30', 'nascimento' => '2026-12-06',
        ], $this->hoje);
        self::assertSame(['data_ida', 'data_volta', 'passaporte_validade', 'nascimento'], array_keys($erros));
        self::assertStringContainsString('04/12/2026', $erros['data_volta']);
    }

    #[TestDox('RN-138: sem volta, o passaporte é conferido contra a ida')]
    public function testPassaporteSemVolta(): void
    {
        $datas = ['data_ida' => '2026-12-20', 'passaporte_validade' => '2026-12-19'];
        $erros = ConferenciaDeDatas::erros($datas, $this->hoje);
        self::assertArrayHasKey('passaporte_validade', $erros);
    }
}
