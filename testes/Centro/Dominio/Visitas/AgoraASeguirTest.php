<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\AgoraASeguir;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class AgoraASeguirTest extends TestCase
{
    #[TestDox('RN-19: às 14:30, visita das 14:00 às 15:00 é agora e a das 16:00 é a seguir')]
    public function testAgoraEASeguir(): void
    {
        $dasQuatorze = $this->visita(1, '2026-12-10', '14:00', '15:00');
        $dasDezesseis = $this->visita(2, '2026-12-10', '16:00', '17:00');
        $cartao = AgoraASeguir::calcular(
            [$this->visita(3, '2026-12-10', '09:00', '10:00'), $dasQuatorze, $dasDezesseis],
            new DateTimeImmutable('2026-12-10 14:30')
        );
        self::assertSame($dasQuatorze, $cartao->agora);
        self::assertSame($dasDezesseis, $cartao->aSeguir);
    }

    #[TestDox('RN-19: dia sem visitas mostra a primeira da próxima data')]
    public function testDiaSemVisitas(): void
    {
        $sexta = $this->visita(1, '2026-12-11', '09:00', '10:00');
        $cartao = AgoraASeguir::calcular(
            [$this->visita(2, '2026-12-11', '11:00', '12:00'), $sexta],
            new DateTimeImmutable('2026-12-10 14:30')
        );
        self::assertNull($cartao->agora);
        self::assertSame($sexta, $cartao->aSeguir);
    }

    #[TestDox('RN-17: solicitada não entra no cartão')]
    public function testSolicitada(): void
    {
        $cartao = AgoraASeguir::calcular(
            [$this->visita(1, '2026-12-10', '14:00', '15:00', EstadoVisita::Solicitada)],
            new DateTimeImmutable('2026-12-10 14:30')
        );
        self::assertNull($cartao->agora);
        self::assertNull($cartao->aSeguir);
    }

    private function visita(
        int $id,
        string $data,
        string $inicio,
        string $fim,
        EstadoVisita $estado = EstadoVisita::Aprovada
    ): Visita {
        $intervalo = new Intervalo(new DateTimeImmutable("{$data} {$inicio}"), new DateTimeImmutable("{$data} {$fim}"));

        return new Visita($id, $intervalo, 1, $estado);
    }
}
