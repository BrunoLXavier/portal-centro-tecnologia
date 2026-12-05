<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\MudarEstadoDeVisitas;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class MudarEstadoDeVisitasTest extends TestCase
{
    private RepositorioDeVisitasEmMemoria $repositorio;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
        $this->repositorio->guardar($this->visita(1, EstadoVisita::Solicitada));
        $this->repositorio->guardar($this->visita(2, EstadoVisita::Aprovada));
        $this->repositorio->guardar($this->visita(3, EstadoVisita::Solicitada));
    }

    #[TestDox('RN-10: aprovar em lote muda as solicitadas e relata as que não podem mudar')]
    public function testAprovarEmLote(): void
    {
        $mudar = new MudarEstadoDeVisitas($this->repositorio);
        $relatorio = $mudar->executar([1, 2, 3, 99], EstadoVisita::Aprovada, null);
        self::assertSame(2, $relatorio->mudaram);
        self::assertSame([2, 99], array_keys($relatorio->naoMudaram));
        self::assertSame(EstadoVisita::Aprovada, $this->repositorio->visitas[1]->estado());
        self::assertSame(EstadoVisita::Aprovada, $this->repositorio->visitas[3]->estado());
    }

    #[TestDox('RN-11: recusar em lote sem motivo não muda nenhuma')]
    public function testRecusarSemMotivo(): void
    {
        $relatorio = (new MudarEstadoDeVisitas($this->repositorio))->executar([1, 3], EstadoVisita::Recusada, null);
        self::assertSame(0, $relatorio->mudaram);
        self::assertSame(EstadoVisita::Solicitada, $this->repositorio->visitas[1]->estado());
    }

    #[TestDox('RN-11: cancelar com motivo grava o estado e o motivo')]
    public function testCancelarComMotivo(): void
    {
        $relatorio = (new MudarEstadoDeVisitas($this->repositorio))->executar([2], EstadoVisita::Cancelada, 5);
        self::assertSame(1, $relatorio->mudaram);
        self::assertSame(EstadoVisita::Cancelada, $this->repositorio->visitas[2]->estado());
        self::assertSame(5, $this->repositorio->motivos[2]);
    }

    private function visita(int $id, EstadoVisita $estado): Visita
    {
        return new Visita($id, new Intervalo(
            new DateTimeImmutable('2026-12-03 10:00'),
            new DateTimeImmutable('2026-12-03 11:00')
        ), 3, $estado);
    }
}
