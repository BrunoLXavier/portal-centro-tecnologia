<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\MarcarRealizadas;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class MarcarRealizadasTest extends TestCase
{
    #[TestDox('RN-12: aprovada com fim no passado vira realizada; solicitada não muda')]
    public function testMarca(): void
    {
        $repositorio = new RepositorioDeVisitasEmMemoria();
        $repositorio->guardar($this->visita(1, '09:00', '10:00', EstadoVisita::Aprovada));
        $repositorio->guardar($this->visita(2, '09:00', '10:00', EstadoVisita::Solicitada));
        $repositorio->guardar($this->visita(3, '14:00', '15:00', EstadoVisita::Aprovada));
        $relogio = new RelogioFixo('2026-12-10 14:30');

        self::assertSame(1, (new MarcarRealizadas($repositorio))->executar($relogio->agora()));
        self::assertSame(EstadoVisita::Realizada, $repositorio->visitas[1]->estado());
        self::assertSame(EstadoVisita::Solicitada, $repositorio->visitas[2]->estado());
        self::assertSame(EstadoVisita::Aprovada, $repositorio->visitas[3]->estado());
    }

    private function visita(int $id, string $inicio, string $fim, EstadoVisita $estado): Visita
    {
        return new Visita($id, new Intervalo(
            new DateTimeImmutable("2026-12-10 {$inicio}"),
            new DateTimeImmutable("2026-12-10 {$fim}")
        ), 1, $estado);
    }
}
