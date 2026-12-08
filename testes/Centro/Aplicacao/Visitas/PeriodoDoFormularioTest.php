<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PeriodoDoFormulario;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PeriodoDoFormularioTest extends TestCase
{
    #[TestDox('RN-184: no mesmo dia, junta a data com Começa e Termina e descarta a Data do fim')]
    public function testMesmoDia(): void
    {
        $dados = PeriodoDoFormulario::juntar([
            'data' => '09/12/2026',
            'hora_inicio' => '10:00',
            'hora_fim' => '11:30',
            'data_fim' => '10/12/2026',
        ]);

        self::assertSame('2026-12-09', $dados['data']);
        self::assertSame('', $dados['data_fim']);
        self::assertSame('2026-12-09 10:00', $dados['inicio_em']);
        self::assertSame('2026-12-09 11:30', $dados['fim_em']);
    }

    #[TestDox('RN-184: "Termina em outro dia" usa a Data do fim')]
    public function testOutroDia(): void
    {
        $dados = PeriodoDoFormulario::juntar([
            'data' => '2026-12-21',
            'hora_inicio' => '09:00',
            'hora_fim' => '11:30',
            'outro_dia' => '1',
            'data_fim' => '22/12/2026',
        ]);

        self::assertSame('2026-12-22', $dados['data_fim']);
        self::assertSame('2026-12-21 09:00', $dados['inicio_em']);
        self::assertSame('2026-12-22 11:30', $dados['fim_em']);
    }

    #[TestDox('RN-184: hora fora do formato ou Data do fim vazia deixam o instante vazio para a conferência')]
    public function testIncompleto(): void
    {
        $dados = PeriodoDoFormulario::juntar([
            'data' => '09/12/2026',
            'hora_inicio' => '9h',
            'hora_fim' => '11:00',
            'outro_dia' => '1',
            'data_fim' => '',
        ]);

        self::assertSame('', $dados['inicio_em']);
        self::assertSame('', $dados['fim_em']);
    }

    #[TestDox('RN-184: sem data válida, os dados voltam como vieram')]
    public function testSemData(): void
    {
        $dados = ['data' => '31/02/2026', 'hora_inicio' => '10:00', 'inicio_em' => 'antes'];

        self::assertSame($dados, PeriodoDoFormulario::juntar($dados));
    }
}
