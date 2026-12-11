<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\ConferenciaDosDias;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ConferenciaDosDiasTest extends TestCase
{
    private ConferenciaDosDias $conferencia;
    private DateTimeImmutable $hoje;

    protected function setUp(): void
    {
        $this->conferencia = new ConferenciaDosDias(new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5]));
        // Segunda, 7 de dezembro de 2026.
        $this->hoje = new DateTimeImmutable('2026-12-07 10:00');
    }

    #[TestDox('RN-199: dois dias com data, começo e fim dentro da grade viram dois intervalos, sem problema')]
    public function testDoisDiasValidos(): void
    {
        [$dias, $problemas] = $this->conferencia->conferir([
            ['2026-12-10 09:00', '2026-12-10 12:00'],
            ['2026-12-11 14:00', '2026-12-11 17:00'],
        ], $this->hoje);

        self::assertSame([], $problemas);
        self::assertSame(
            ['2026-12-10 09:00|2026-12-10 12:00', '2026-12-11 14:00|2026-12-11 17:00'],
            array_map(
                static fn (Intervalo $dia): string => $dia->inicio->format('Y-m-d H:i') . '|'
                    . $dia->fim->format('Y-m-d H:i'),
                $dias
            )
        );
    }

    #[TestDox('RN-199: cada problema leva o número do dia')]
    public function testProblemasComONumeroDoDia(): void
    {
        [, $problemas] = $this->conferencia->conferir([
            ['2026-12-10 09:00', '2026-12-10 12:00'],
            ['', '2026-12-11 12:00'],
            ['2026-12-11 12:00', '2026-12-11 10:00'],
        ], $this->hoje);

        self::assertSame([
            'Dia 2: escolha a data, a hora do começo e a do fim.',
            'Dia 3: o fim precisa ser depois do começo.',
        ], $problemas);
    }

    #[TestDox('RN-199: o dia começa e termina na mesma data')]
    public function testMesmaData(): void
    {
        [, $problemas] = $this->conferencia->conferir([['2026-12-10 16:00', '2026-12-11 09:00']], $this->hoje);

        self::assertSame(['Dia 1: o dia começa e termina na mesma data.'], $problemas);
    }

    #[TestDox('RN-199: não há dois dias com a mesma data')]
    public function testDataRepetida(): void
    {
        [, $problemas] = $this->conferencia->conferir([
            ['2026-12-10 09:00', '2026-12-10 10:00'],
            ['2026-12-10 14:00', '2026-12-10 15:00'],
        ], $this->hoje);

        self::assertSame(['Dia 2: essa data já está em outro dia.'], $problemas);
    }

    #[TestDox('RN-199: no site, nenhum dia antes de hoje; no painel, que registra o que passou, o dia passado vale')]
    public function testDiaPassado(): void
    {
        $passado = [['2026-12-04 09:00', '2026-12-04 10:00']];

        self::assertSame(
            ['Dia 1: escolha uma data a partir de hoje.'],
            $this->conferencia->conferir($passado, $this->hoje)[1]
        );
        self::assertSame([], $this->conferencia->conferir($passado, null)[1]);
    }

    #[TestDox('RN-199 e RN-13: cada dia segue a grade; sábado é recusado só naquele dia')]
    public function testGradeEmCadaDia(): void
    {
        [$dias, $problemas] = $this->conferencia->conferir([
            ['2026-12-11 09:00', '2026-12-11 10:00'],
            ['2026-12-12 09:00', '2026-12-12 10:00'],
        ], $this->hoje);

        self::assertCount(1, $dias);
        self::assertCount(1, $problemas);
        self::assertStringStartsWith('Dia 2: ', $problemas[0]);
    }
}
