<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AgendaPublica;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ConsultarAgendaPublica;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RelogioDoSite;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ConsultarAgendaPublicaTest extends TestCase
{
    private const SALA = 2;

    private RepositorioDeVisitasEmMemoria $repositorio;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
    }

    #[TestDox('RN-17: solicitada, recusada e cancelada ficam fora')]
    public function testSoPublicas(): void
    {
        $this->guardar(1, '10:00', '11:00', EstadoVisita::Aprovada);
        $this->guardar(2, '11:00', '12:00', EstadoVisita::Solicitada);
        $this->guardar(3, '12:00', '13:00', EstadoVisita::Recusada);
        $this->guardar(4, '13:00', '14:00', EstadoVisita::Cancelada);
        $this->guardar(5, '08:00', '09:00', EstadoVisita::Realizada);

        self::assertSame(['org 5', 'org 1'], $this->organizacoes($this->consultar('2026-12-10 07:00')));
    }

    #[TestDox('RN-17: conflito entre aprovada e solicitada não aparece (ponto 3)')]
    public function testConflitoSoEntreAprovadas(): void
    {
        $this->guardar(1, '14:30', '17:00', EstadoVisita::Aprovada);
        $this->guardar(2, '15:00', '16:00', EstadoVisita::Solicitada);

        self::assertNull($this->consultar('2026-12-10 07:00')->visitas[0]->conflitoAs);
    }

    #[TestDox('RN-17: duas aprovadas na mesma sala mostram a hora da outra reserva')]
    public function testConflitoEntreAprovadas(): void
    {
        $this->guardar(1, '14:30', '17:00', EstadoVisita::Aprovada);
        $this->guardar(2, '16:00', '18:00', EstadoVisita::Aprovada);

        $visitas = $this->consultar('2026-12-10 07:00')->visitas;
        self::assertSame('16:00', $visitas[0]->conflitoAs);
        self::assertSame('14:30', $visitas[1]->conflitoAs);
    }

    #[TestDox('RN-12: aprovada com fim no passado aparece como realizada, sem esperar a tarefa')]
    public function testTerminadaComoRealizada(): void
    {
        $this->guardar(1, '09:00', '10:00', EstadoVisita::Aprovada);
        $this->guardar(2, '16:00', '17:00', EstadoVisita::Aprovada);

        $visitas = $this->consultar('2026-12-10 14:30')->visitas;
        self::assertTrue($visitas[0]->realizada);
        self::assertFalse($visitas[1]->realizada);
    }

    #[TestDox('Ponto 1: com o servidor em UTC, o cartão usa America/Sao_Paulo')]
    public function testFusoDoPredio(): void
    {
        $this->guardar(1, '14:00', '15:00', EstadoVisita::Aprovada);
        $instanteUtc = new DateTimeImmutable('2026-12-10 17:30', new DateTimeZone('UTC'));
        $relogio = new RelogioDoSite('America/Sao_Paulo', static fn (): DateTimeImmutable => $instanteUtc);

        $agenda = (new ConsultarAgendaPublica($this->repositorio, $relogio, 5, '12:00'))->executar();
        self::assertSame('org 1', $agenda->emAndamento?->visita->organizacao);
    }

    #[TestDox('RN-19: sem mais visitas na janela, "A seguir" é a primeira da próxima data, fora dela')]
    public function testASeguirForaDaJanela(): void
    {
        $this->guardar(1, '09:00', '10:00', EstadoVisita::Aprovada, '2026-12-15');

        $agenda = $this->consultar('2026-12-10 14:30');
        self::assertSame([], $agenda->visitas);
        self::assertSame('org 1', $agenda->aSeguir?->visita->organizacao);
    }

    #[TestDox('RN-196: sem mais nada hoje, a faixa traz todas as visitas do dia da próxima, em ordem')]
    public function testDiaDoProximo(): void
    {
        $this->guardar(1, '09:00', '10:00', EstadoVisita::Realizada);
        $this->guardar(2, '14:00', '15:00', EstadoVisita::Aprovada, '2026-12-11');
        $this->guardar(3, '09:00', '10:00', EstadoVisita::Aprovada, '2026-12-11');
        $this->guardar(4, '09:00', '10:00', EstadoVisita::Aprovada, '2026-12-14');

        $agenda = $this->consultar('2026-12-10 16:00');
        self::assertSame(
            ['org 3', 'org 2'],
            array_map(static fn (ItemDaAgenda $item): string => $item->visita->organizacao, $agenda->diaDoProximo)
        );
    }

    #[TestDox('RN-196: com a próxima ainda hoje, não há faixa do próximo dia')]
    public function testSemDiaDoProximo(): void
    {
        $this->guardar(1, '17:00', '18:00', EstadoVisita::Aprovada);
        $this->guardar(2, '09:00', '10:00', EstadoVisita::Aprovada, '2026-12-11');

        self::assertSame([], $this->consultar('2026-12-10 16:00')->diaDoProximo);
    }

    private function consultar(string $agora): AgendaPublica
    {
        return (new ConsultarAgendaPublica($this->repositorio, new RelogioFixo($agora), 5, '12:00'))->executar();
    }

    /** @return list<string> */
    private function organizacoes(AgendaPublica $agenda): array
    {
        return array_map(static fn (ItemDaAgenda $item): string => $item->visita->organizacao, $agenda->visitas);
    }

    private function guardar(
        int $id,
        string $inicio,
        string $fim,
        EstadoVisita $estado,
        string $data = '2026-12-10'
    ): void {
        $this->repositorio->guardar(new Visita($id, new Intervalo(
            new DateTimeImmutable("{$data} {$inicio}"),
            new DateTimeImmutable("{$data} {$fim}")
        ), self::SALA, $estado));
        $this->repositorio->organizacoes[$id] = "org {$id}";
    }
}
