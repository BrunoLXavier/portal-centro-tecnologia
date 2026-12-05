<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\MotivoObrigatorio;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\TransicaoInvalida;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class EstadoVisitaTest extends TestCase
{
    #[TestDox('RN-10: solicitada pode ir para aprovada e recusada, e não para realizada')]
    public function testSolicitada(): void
    {
        $solicitada = EstadoVisita::Solicitada;
        self::assertTrue($solicitada->podeIrPara(EstadoVisita::Aprovada));
        self::assertTrue($solicitada->podeIrPara(EstadoVisita::Recusada));
        self::assertFalse($solicitada->podeIrPara(EstadoVisita::Realizada));
        self::assertFalse($solicitada->podeIrPara(EstadoVisita::Cancelada));
    }

    #[TestDox('RN-10: aprovada pode ir para cancelada e realizada')]
    public function testAprovada(): void
    {
        $aprovada = EstadoVisita::Aprovada;
        self::assertTrue($aprovada->podeIrPara(EstadoVisita::Cancelada));
        self::assertTrue($aprovada->podeIrPara(EstadoVisita::Realizada));
        self::assertFalse($aprovada->podeIrPara(EstadoVisita::Recusada));
        self::assertFalse($aprovada->podeIrPara(EstadoVisita::Solicitada));
    }

    #[TestDox('RN-10: recusada, cancelada e realizada não mudam')]
    public function testFinais(): void
    {
        foreach ([EstadoVisita::Recusada, EstadoVisita::Cancelada, EstadoVisita::Realizada] as $final) {
            foreach (EstadoVisita::cases() as $destino) {
                self::assertFalse($final->podeIrPara($destino), "{$final->value} → {$destino->value}");
            }
        }
    }

    #[TestDox('RN-10: mudar para estado fora do fluxo lança TransicaoInvalida')]
    public function testMudarForaDoFluxo(): void
    {
        $this->expectException(TransicaoInvalida::class);
        $this->visita(EstadoVisita::Solicitada)->mudarEstado(EstadoVisita::Realizada, null);
    }

    #[TestDox('RN-11: recusar sem motivo lança MotivoObrigatorio')]
    public function testRecusarSemMotivo(): void
    {
        $this->expectException(MotivoObrigatorio::class);
        $this->visita(EstadoVisita::Solicitada)->mudarEstado(EstadoVisita::Recusada, null);
    }

    #[TestDox('RN-11: cancelar sem motivo lança MotivoObrigatorio')]
    public function testCancelarSemMotivo(): void
    {
        $this->expectException(MotivoObrigatorio::class);
        $this->visita(EstadoVisita::Aprovada)->mudarEstado(EstadoVisita::Cancelada, 0);
    }

    #[TestDox('RN-11: recusar com motivo guarda o motivo; aprovar não guarda motivo')]
    public function testMotivoGuardado(): void
    {
        $recusada = $this->visita(EstadoVisita::Solicitada);
        $recusada->mudarEstado(EstadoVisita::Recusada, 7);
        self::assertSame(EstadoVisita::Recusada, $recusada->estado());
        self::assertSame(7, $recusada->motivoId());
        $aprovada = $this->visita(EstadoVisita::Solicitada);
        $aprovada->mudarEstado(EstadoVisita::Aprovada, 7);
        self::assertNull($aprovada->motivoId());
    }

    #[TestDox('RN-17: só aprovada e realizada são públicas; RN-14: só solicitada e aprovada ocupam sala')]
    public function testPublicoEOcupaSala(): void
    {
        $publicos = array_filter(EstadoVisita::cases(), static fn (EstadoVisita $e): bool => $e->ehPublico());
        $ocupam = array_filter(EstadoVisita::cases(), static fn (EstadoVisita $e): bool => $e->ocupaSala());
        self::assertSame([EstadoVisita::Aprovada, EstadoVisita::Realizada], array_values($publicos));
        self::assertSame([EstadoVisita::Solicitada, EstadoVisita::Aprovada], array_values($ocupam));
    }

    private function visita(EstadoVisita $estado): Visita
    {
        return new Visita(1, new Intervalo(
            new DateTimeImmutable('2026-12-03 10:00'),
            new DateTimeImmutable('2026-12-03 11:00')
        ), 1, $estado);
    }
}
