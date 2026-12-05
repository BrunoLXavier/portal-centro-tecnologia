<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\PedacoDoDia;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Periodo;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PedacoDoDiaTest extends TestCase
{
    #[TestDox('RN-20: de quinta 9h a segunda 12h toca cinco dias; a agenda mostra quinta, sexta e segunda')]
    public function testAtravessaOFimDeSemana(): void
    {
        $pedacos = PedacoDoDia::doIntervalo(
            $this->intervalo('2026-12-10 09:00', '2026-12-14 12:00'),
            $this->janela('2026-12-07', '2026-12-20')
        );
        self::assertSame(['2026-12-10', '2026-12-11', '2026-12-14'], $this->dias($pedacos));
        self::assertSame([1, 2, 5], array_map(static fn (PedacoDoDia $p): int => $p->numero, $pedacos));
        self::assertSame(5, $pedacos[0]->totalDeDias);
        self::assertSame('2026-12-10 09:00', $pedacos[0]->inicio->format('Y-m-d H:i'));
        self::assertSame('2026-12-11 00:00', $pedacos[0]->fim->format('Y-m-d H:i'));
        self::assertSame('2026-12-14 12:00', $pedacos[2]->fim->format('Y-m-d H:i'));
        self::assertTrue($pedacos[0]->ehPrimeiro());
        self::assertFalse($pedacos[1]->ehUltimo());
        self::assertTrue($pedacos[2]->ehUltimo());
    }

    #[TestDox('RN-20: só os dias dentro da janela; a contagem segue o calendário do pedido')]
    public function testCortaPelaJanela(): void
    {
        $pedacos = PedacoDoDia::doIntervalo(
            $this->intervalo('2026-12-10 09:00', '2026-12-14 12:00'),
            $this->janela('2026-12-14', '2026-12-20')
        );
        self::assertSame(['2026-12-14'], $this->dias($pedacos));
        self::assertSame(5, $pedacos[0]->numero);
    }

    #[TestDox('RN-20: pedido que termina à meia-noite não toca o dia seguinte')]
    public function testTerminaAMeiaNoite(): void
    {
        $pedacos = PedacoDoDia::doIntervalo(
            $this->intervalo('2026-12-10 18:00', '2026-12-11 00:00'),
            $this->janela('2026-12-07', '2026-12-13')
        );
        self::assertSame(['2026-12-10'], $this->dias($pedacos));
        self::assertTrue($pedacos[0]->ehPrimeiro() && $pedacos[0]->ehUltimo());
    }

    private function intervalo(string $inicio, string $fim): Intervalo
    {
        return new Intervalo(new DateTimeImmutable($inicio), new DateTimeImmutable($fim));
    }

    private function janela(string $primeiro, string $ultimo): Periodo
    {
        return new Periodo(new DateTimeImmutable($primeiro), new DateTimeImmutable($ultimo));
    }

    /**
     * @param list<PedacoDoDia> $pedacos
     * @return list<string>
     */
    private function dias(array $pedacos): array
    {
        return array_map(static fn (PedacoDoDia $p): string => $p->dia->format('Y-m-d'), $pedacos);
    }
}
