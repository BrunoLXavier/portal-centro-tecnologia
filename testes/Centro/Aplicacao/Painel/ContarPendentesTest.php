<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Painel;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\ContarPendentes;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\Pendencia;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\RepositorioDePendentes;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Aplicacao\Visitas\RepositorioDeVisitasEmMemoria;

final class ContarPendentesTest extends TestCase
{
    private RepositorioDeVisitasEmMemoria $visitas;

    /** @var array<string, Pendencia> */
    private array $pendencias = [];

    private int $urgentes = 0;

    protected function setUp(): void
    {
        $this->visitas = new RepositorioDeVisitasEmMemoria();
    }

    #[TestDox('RN-163: o número e o mais antigo vêm do repositório, para cada tipo das telas de pedidos')]
    public function testPendencia(): void
    {
        $antigo = new DateTimeImmutable('2026-12-01 09:00');
        $this->pendencias['acessos'] = new Pendencia(3, $antigo);

        $pendencia = $this->contar()->pendencia('acessos');

        self::assertSame(3, $pendencia->quantidade);
        self::assertSame($antigo, $pendencia->maisAntigo);
        self::assertSame(0, $pendencia->destaque);
    }

    #[TestDox('RN-162: tipo fora das telas de pedidos é recusado')]
    public function testTipoDesconhecido(): void
    {
        self::assertFalse(ContarPendentes::conhece('usuarios'));
        $this->expectException(InvalidArgumentException::class);
        $this->contar()->pendencia('usuarios');
    }

    #[TestDox('RN-163: nas visitas, o destaque conta as solicitadas com conflito de sala (RN-14)')]
    public function testVisitasComConflito(): void
    {
        $this->pendencias['visitas'] = new Pendencia(3, null);
        $comConflito = $this->visita(1, '10:00', '11:00', EstadoVisita::Solicitada, 2);
        $semConflito = $this->visita(2, '14:00', '15:00', EstadoVisita::Solicitada, 2);
        $outraSala = $this->visita(3, '10:00', '11:00', EstadoVisita::Solicitada, 5);
        $this->visita(4, '10:30', '12:00', EstadoVisita::Aprovada, 2);
        $this->visita(5, '14:00', '15:00', EstadoVisita::Recusada, 2);
        $repositorio = $this->repositorio([$comConflito, $semConflito, $outraSala]);

        $resumo = (new ContarPendentes($repositorio, $this->visitas))->resumo('visitas');

        self::assertSame(3, $resumo->quantidade);
        self::assertSame(1, $resumo->destaque, 'recusada não ocupa a sala; outra sala não conflita');
    }

    #[TestDox('RN-163: na manutenção, o destaque são as urgentes; nos outros tipos, não há destaque')]
    public function testManutencaoUrgente(): void
    {
        $this->pendencias['manutencoes'] = new Pendencia(4, null);
        $this->pendencias['noticiasenviadas'] = new Pendencia(2, null);
        $this->urgentes = 1;

        self::assertSame(1, $this->contar()->resumo('manutencoes')->destaque);
        self::assertSame(0, $this->contar()->resumo('noticiasenviadas')->destaque);
    }

    private function contar(): ContarPendentes
    {
        return new ContarPendentes($this->repositorio([]), $this->visitas);
    }

    /** @param list<Visita> $solicitadas */
    private function repositorio(array $solicitadas): RepositorioDePendentes
    {
        return new class ($this->pendencias, $solicitadas, $this->urgentes) implements RepositorioDePendentes {
            /**
             * @param array<string, Pendencia> $pendencias
             * @param list<Visita> $solicitadas
             */
            public function __construct(
                private readonly array $pendencias,
                private readonly array $solicitadas,
                private readonly int $urgentes,
            ) {
            }

            public function pendencia(string $tipo): Pendencia
            {
                return $this->pendencias[$tipo] ?? new Pendencia(0, null);
            }

            public function visitasSolicitadas(): array
            {
                return $this->solicitadas;
            }

            public function manutencoesUrgentes(): int
            {
                return $this->urgentes;
            }
        };
    }

    private function visita(int $id, string $inicio, string $fim, EstadoVisita $estado, int $sala): Visita
    {
        $visita = new Visita($id, new Intervalo(
            new DateTimeImmutable("2026-12-10 {$inicio}"),
            new DateTimeImmutable("2026-12-10 {$fim}")
        ), $sala, $estado);
        $this->visitas->guardar($visita);

        return $visita;
    }
}
