<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\JanelaDaAgenda;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class JanelaDaAgendaTest extends TestCase
{
    #[TestDox('RN-20: quinta às 10:00 mostra só a semana corrente')]
    public function testQuinta(): void
    {
        self::assertSame(['2026-12-07', '2026-12-11'], $this->periodo('2026-12-10 10:00'));
    }

    #[TestDox('RN-20: sexta às 12:00 inclui a semana seguinte')]
    public function testSextaMeioDia(): void
    {
        self::assertSame(['2026-12-07', '2026-12-18'], $this->periodo('2026-12-11 12:00'));
    }

    #[TestDox('RN-20: sexta às 11:59 não inclui')]
    public function testSextaAntesDoMeioDia(): void
    {
        self::assertSame(['2026-12-07', '2026-12-11'], $this->periodo('2026-12-11 11:59'));
    }

    #[TestDox('RN-20: no domingo a janela ainda é a da semana que termina, com a seguinte')]
    public function testDomingo(): void
    {
        self::assertSame(['2026-12-07', '2026-12-18'], $this->periodo('2026-12-13 20:00'));
    }

    /** @return array{string, string} */
    private function periodo(string $agora): array
    {
        $periodo = (new JanelaDaAgenda())->periodo(
            new DateTimeImmutable($agora, new DateTimeZone('America/Sao_Paulo')),
            5,
            '12:00'
        );

        return [$periodo->primeiroDia->format('Y-m-d'), $periodo->ultimoDia->format('Y-m-d')];
    }
}
