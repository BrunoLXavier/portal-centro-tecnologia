<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\PedacoDoDia;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Periodo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class DiasDaVisitaTest extends TestCase
{
    #[TestDox('RN-200: visita de dois dias não ocupa a noite entre eles')]
    public function testNoiteLivre(): void
    {
        $doisDias = $this->visita(1, ['2026-12-10 09:00|2026-12-10 17:00', '2026-12-11 09:00|2026-12-11 17:00']);

        self::assertFalse($doisDias->sobrepoe($this->visita(2, ['2026-12-10 18:00|2026-12-10 20:00'])));
        self::assertTrue($doisDias->sobrepoe($this->visita(3, ['2026-12-11 16:00|2026-12-11 18:00'])));
        self::assertFalse($doisDias->contem(new DateTimeImmutable('2026-12-10 23:00')));
        self::assertTrue($doisDias->contem(new DateTimeImmutable('2026-12-11 10:00')));
    }

    #[TestDox('RN-200: visita antiga, sem dias próprios, vale como um dia com o seu início e o seu fim')]
    public function testVisitaAntiga(): void
    {
        $antiga = new Visita(1, $this->intervalo('2026-12-10 09:00|2026-12-10 12:00'), 2, EstadoVisita::Aprovada);

        self::assertCount(1, $antiga->dias());
        self::assertSame('2026-12-10 09:00', $antiga->dias()[0]->inicio->format('Y-m-d H:i'));
    }

    #[TestDox('RN-196: o próximo início é o do primeiro dia que ainda não começou')]
    public function testProximoInicio(): void
    {
        $doisDias = $this->visita(1, ['2026-12-10 09:00|2026-12-10 17:00', '2026-12-11 09:00|2026-12-11 17:00']);

        self::assertSame(
            '2026-12-11 09:00',
            $doisDias->proximoInicioDepois(new DateTimeImmutable('2026-12-10 12:00'))?->format('Y-m-d H:i')
        );
        self::assertNull($doisDias->proximoInicioDepois(new DateTimeImmutable('2026-12-11 10:00')));
    }

    #[TestDox('RN-200: na agenda, cada dia aparece com o seu horário e a marca "dia N de M"')]
    public function testPedacosPorDia(): void
    {
        $tresDias = $this->visita(1, [
            '2026-12-10 09:00|2026-12-10 12:00',
            '2026-12-11 14:00|2026-12-11 17:00',
            '2026-12-15 09:00|2026-12-15 10:00',
        ]);
        $pedacos = PedacoDoDia::dosDias(
            $tresDias->dias(),
            new Periodo(new DateTimeImmutable('2026-12-07'), new DateTimeImmutable('2026-12-11'))
        );

        self::assertSame(
            ['2026-12-10 09:00-12:00 1/3', '2026-12-11 14:00-17:00 2/3'],
            array_map(
                static fn (PedacoDoDia $p): string => $p->inicio->format('Y-m-d H:i') . '-' . $p->fim->format('H:i')
                    . " {$p->numero}/{$p->totalDeDias}",
                $pedacos
            )
        );
    }

    /** @param list<string> $dias "início|fim" de cada dia */
    private function visita(int $id, array $dias): Visita
    {
        $intervalos = array_map($this->intervalo(...), $dias);

        return new Visita(
            $id,
            new Intervalo($intervalos[0]->inicio, $intervalos[count($intervalos) - 1]->fim),
            2,
            EstadoVisita::Aprovada,
            $intervalos
        );
    }

    private function intervalo(string $dia): Intervalo
    {
        [$inicio, $fim] = explode('|', $dia);

        return new Intervalo(new DateTimeImmutable($inicio), new DateTimeImmutable($fim));
    }
}
