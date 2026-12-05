<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ConsultarAgendaCompleta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ConsultarSalasOcupadas;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\FiltroDaAgenda;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ConsultarAgendaCompletaTest extends TestCase
{
    private RepositorioDeVisitasEmMemoria $repositorio;
    private ConsultarAgendaCompleta $consultar;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
        // Quarta, 9 de dezembro de 2026, às 13h.
        $this->consultar = new ConsultarAgendaCompleta($this->repositorio, new RelogioFixo('2026-12-09 13:00'));
        $realizada = EstadoVisita::Realizada;
        $aprovada = EstadoVisita::Aprovada;
        $this->guardar(1, '2026-12-08 09:00', '2026-12-08 11:00', 2, $realizada, 'Laboratório A', 'Unidade X');
        $this->guardar(2, '2026-12-10 09:00', '2026-12-14 12:00', 3, $aprovada, 'Empresa B', 'Unidade Y');
        $this->guardar(3, '2026-12-09 10:00', '2026-12-09 12:00', 2, $aprovada, 'Empresa C', 'Unidade X');
        $this->guardar(4, '2026-12-09 14:00', '2026-12-09 15:00', 2, EstadoVisita::Solicitada, 'Pendente D', '');
    }

    #[TestDox('RN-94, RN-18, RN-20: semana com aprovadas e realizadas, um item por dia útil, em ordem')]
    public function testSemana(): void
    {
        $itens = $this->consultar->executar(new FiltroDaAgenda('semana', new DateTimeImmutable('2026-12-09')));
        self::assertSame(
            ['Laboratório A 08', 'Empresa C 09', 'Empresa B 10', 'Empresa B 11'],
            $this->resumo($itens)
        );
        $realizadas = array_map(static fn (ItemDaAgenda $i): bool => $i->realizada, $itens);
        self::assertSame([true, true, false, false], $realizadas);
    }

    #[TestDox('RN-94: o mês cobre as semanas inteiras e mostra o pedaço de segunda do pedido longo')]
    public function testMes(): void
    {
        $filtro = new FiltroDaAgenda('mes', new DateTimeImmutable('2026-12-20'));
        self::assertSame('2026-11-30', $filtro->periodo()->primeiroDia->format('Y-m-d'));
        self::assertSame('2027-01-03', $filtro->periodo()->ultimoDia->format('Y-m-d'));
        self::assertContains('Empresa B 14', $this->resumo($this->consultar->executar($filtro)));
        self::assertSame('semana', (new FiltroDaAgenda('ano', new DateTimeImmutable()))->visao);
    }

    #[TestDox('RN-94: filtros por texto, sala e unidade')]
    public function testFiltros(): void
    {
        $dia = new DateTimeImmutable('2026-12-09');
        self::assertSame(
            ['Empresa C 09'],
            $this->resumo($this->consultar->executar(new FiltroDaAgenda('semana', $dia, 'empresa c')))
        );
        self::assertSame(
            ['Laboratório A 08', 'Empresa C 09'],
            $this->resumo($this->consultar->executar(new FiltroDaAgenda('semana', $dia, '', 'Sala 2')))
        );
        self::assertSame(
            ['Empresa B 10', 'Empresa B 11'],
            $this->resumo($this->consultar->executar(new FiltroDaAgenda('semana', $dia, '', '', 'Unidade Y')))
        );
    }

    #[TestDox('RN-14, RN-15: salas ocupadas são as das aprovadas que se sobrepõem, inclusive de vários dias')]
    public function testSalasOcupadas(): void
    {
        $this->guardar(5, '2026-12-11 09:00', '2026-12-11 10:00', null, EstadoVisita::Aprovada, 'Sem sala', '');
        $ocupadas = (new ConsultarSalasOcupadas($this->repositorio))->executar(new Intervalo(
            new DateTimeImmutable('2026-12-09 11:00'),
            new DateTimeImmutable('2026-12-11 09:30')
        ));
        self::assertSame([2, 3], array_map(static fn (Visita $v): int => (int) $v->id, $ocupadas));
    }

    private function guardar(
        int $id,
        string $inicio,
        string $fim,
        ?int $sala,
        EstadoVisita $estado,
        string $organizacao,
        string $unidade
    ): void {
        $intervalo = new Intervalo(new DateTimeImmutable($inicio), new DateTimeImmutable($fim));
        $this->repositorio->guardar(new Visita($id, $intervalo, $sala, $estado));
        $this->repositorio->organizacoes[$id] = $organizacao;
        $this->repositorio->unidades[$id] = $unidade;
    }

    /**
     * @param list<ItemDaAgenda> $itens
     * @return list<string> organização e dia de cada item
     */
    private function resumo(array $itens): array
    {
        return array_map(
            static fn (ItemDaAgenda $i): string => $i->visita->titulo() . ' ' . $i->pedaco?->dia->format('d'),
            $itens
        );
    }
}
