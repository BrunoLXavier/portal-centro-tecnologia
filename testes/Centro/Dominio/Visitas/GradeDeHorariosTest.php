<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class GradeDeHorariosTest extends TestCase
{
    private GradeDeHorarios $grade;

    protected function setUp(): void
    {
        $this->grade = new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5]);
    }

    #[TestDox('RN-13: grade de 08:00 a 18:00 tem 21 opções')]
    public function testOpcoes(): void
    {
        $opcoes = $this->grade->opcoes();
        self::assertCount(21, $opcoes);
        self::assertSame('08:00', $opcoes[0]);
        self::assertSame('08:30', $opcoes[1]);
        self::assertSame('18:00', $opcoes[20]);
    }

    #[TestDox('RN-13: fim antes do início é recusado')]
    public function testFimAntesDoInicio(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Intervalo(new DateTimeImmutable('2026-12-03 11:00'), new DateTimeImmutable('2026-12-03 10:00'));
    }

    #[TestDox('RN-13: fim igual ao início é recusado')]
    public function testFimIgualAoInicio(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Intervalo(new DateTimeImmutable('2026-12-03 10:00'), new DateTimeImmutable('2026-12-03 10:00'));
    }

    #[TestDox('RN-13: sábado é recusado com dias seg a sex')]
    public function testSabado(): void
    {
        self::assertNotNull($this->grade->confere($this->intervalo('2026-12-05', '10:00', '11:00')));
        self::assertFalse($this->grade->aceitaODia(new DateTimeImmutable('2026-12-05')));
        self::assertNull($this->grade->confere($this->intervalo('2026-12-04', '10:00', '11:00')));
    }

    #[TestDox('RN-13: horário fora da grade de 30 minutos ou do funcionamento é recusado')]
    public function testForaDaGrade(): void
    {
        self::assertNull($this->grade->confere($this->intervalo('2026-12-03', '08:00', '18:00')));
        self::assertNotNull($this->grade->confere($this->intervalo('2026-12-03', '10:15', '11:00')));
        self::assertNotNull($this->grade->confere($this->intervalo('2026-12-03', '07:30', '09:00')));
        self::assertNotNull($this->grade->confere($this->intervalo('2026-12-03', '17:00', '18:30')));
    }

    private function intervalo(string $data, string $inicio, string $fim): Intervalo
    {
        return new Intervalo(new DateTimeImmutable("{$data} {$inicio}"), new DateTimeImmutable("{$data} {$fim}"));
    }
}
