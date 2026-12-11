<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PeriodoDoFormulario;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PeriodoDoFormularioTest extends TestCase
{
    #[TestDox('RN-199: os dias voltam em ordem de data; início e fim da visita são o do primeiro e o do último')]
    public function testOrdemEEnvelope(): void
    {
        $dados = PeriodoDoFormulario::juntar(['dias' => [
            ['data' => '11/12/2026', 'hora_inicio' => '14:00', 'hora_fim' => '17:00'],
            ['data' => '', 'hora_inicio' => '', 'hora_fim' => ''],
            ['data' => '2026-12-10', 'hora_inicio' => '09:00', 'hora_fim' => '12:00'],
        ]]);

        self::assertSame([
            ['2026-12-10 09:00', '2026-12-10 12:00'],
            ['2026-12-11 14:00', '2026-12-11 17:00'],
        ], $dados['dias_em']);
        self::assertSame('2026-12-10 09:00', $dados['inicio_em']);
        self::assertSame('2026-12-11 17:00', $dados['fim_em']);
    }

    #[TestDox('RN-199: dia sem data ou hora válida vai para o fim, vazio, para a conferência apontá-lo')]
    public function testDiaIncompleto(): void
    {
        $dados = PeriodoDoFormulario::juntar(['dias' => [
            ['data' => '30/02/2026', 'hora_inicio' => '09:00', 'hora_fim' => '10:00'],
            ['data' => '2026-12-10', 'hora_inicio' => '09:00', 'hora_fim' => '25:00'],
        ]]);

        self::assertSame([['2026-12-10 09:00', ''], ['', '']], $dados['dias_em']);
    }
}
