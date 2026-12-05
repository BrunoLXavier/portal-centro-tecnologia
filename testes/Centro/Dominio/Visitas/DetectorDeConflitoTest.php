<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class DetectorDeConflitoTest extends TestCase
{
    private const SALA = 3;

    #[TestDox('RN-14: 10:00–11:00 e 10:30–11:30 na mesma sala conflitam')]
    public function testSobrepostas(): void
    {
        $outra = $this->visita(2, '10:30', '11:30');
        self::assertSame([$outra], $this->conflitos($this->visita(1, '10:00', '11:00'), [$outra]));
    }

    #[TestDox('RN-14: 10:00–11:00 e 11:00–12:00 não conflitam')]
    public function testEncostadas(): void
    {
        $dasDez = $this->visita(1, '10:00', '11:00');
        $dasOnze = $this->visita(2, '11:00', '12:00');
        self::assertSame([], $this->conflitos($dasDez, [$dasOnze]));
        self::assertSame([], $this->conflitos($dasOnze, [$dasDez]));
    }

    #[TestDox('RN-14: sala sem preferência nunca conflita')]
    public function testSemPreferencia(): void
    {
        $semSala = $this->visita(1, '10:00', '11:00', EstadoVisita::Aprovada, null);
        self::assertSame([], $this->conflitos($semSala, [$this->visita(2, '10:00', '11:00')]));
        self::assertSame([], $this->conflitos($this->visita(2, '10:00', '11:00'), [$semSala]));
    }

    #[TestDox('RN-14: outra sala não conflita')]
    public function testOutraSala(): void
    {
        $outraSala = $this->visita(2, '10:00', '11:00', EstadoVisita::Aprovada, self::SALA + 1);
        self::assertSame([], $this->conflitos($this->visita(1, '10:00', '11:00'), [$outraSala]));
    }

    #[TestDox('RN-14: recusada não conflita')]
    public function testRecusada(): void
    {
        $alvo = $this->visita(1, '10:00', '11:00');
        foreach ([EstadoVisita::Recusada, EstadoVisita::Cancelada, EstadoVisita::Realizada] as $estado) {
            $outra = $this->visita(2, '10:00', '11:00', $estado);
            self::assertSame([], $this->conflitos($alvo, [$outra]), $estado->value);
            self::assertSame([], $this->conflitos($outra, [$alvo]), $estado->value);
        }
    }

    #[TestDox('RN-14: a própria visita é ignorada ao editar')]
    public function testPropria(): void
    {
        $gravada = $this->visita(1, '10:00', '11:00');
        self::assertSame([], $this->conflitos($this->visita(1, '10:30', '11:30'), [$gravada]));
    }

    #[TestDox('RN-14: visita nova, sem ID, conflita com as gravadas')]
    public function testNova(): void
    {
        $gravada = $this->visita(1, '10:00', '11:00');
        self::assertSame([$gravada], $this->conflitos($this->visita(null, '10:30', '11:30'), [$gravada]));
    }

    #[TestDox('RN-16: escopo da administração inclui solicitadas')]
    public function testEscopoDaAdministracao(): void
    {
        $solicitada = $this->visita(2, '10:00', '11:00', EstadoVisita::Solicitada);
        $aprovada = $this->visita(3, '10:30', '11:30', EstadoVisita::Aprovada);
        $alvo = $this->visita(1, '10:00', '12:00');
        self::assertSame([$solicitada, $aprovada], $this->conflitos($alvo, [$solicitada, $aprovada]));
    }

    #[TestDox('RN-15: escopo do site considera só aprovadas e não revela solicitadas')]
    public function testEscopoDoSite(): void
    {
        $solicitada = $this->visita(2, '10:00', '11:00', EstadoVisita::Solicitada);
        $aprovada = $this->visita(3, '10:30', '11:30', EstadoVisita::Aprovada);
        $pedido = $this->visita(null, '10:00', '12:00', EstadoVisita::Solicitada);
        $conflitos = (new DetectorDeConflito())
            ->conflitos($pedido, [$solicitada, $aprovada], EscopoDoConflito::SoAprovadas);
        self::assertSame([$aprovada], $conflitos);
    }

    /**
     * @param list<Visita> $outras
     * @return list<Visita>
     */
    private function conflitos(Visita $alvo, array $outras): array
    {
        return (new DetectorDeConflito())->conflitos($alvo, $outras, EscopoDoConflito::SolicitadasEAprovadas);
    }

    private function visita(
        ?int $id,
        string $inicio,
        string $fim,
        EstadoVisita $estado = EstadoVisita::Aprovada,
        ?int $sala = self::SALA,
    ): Visita {
        return new Visita($id, new Intervalo(
            new DateTimeImmutable("2026-12-03 {$inicio}"),
            new DateTimeImmutable("2026-12-03 {$fim}")
        ), $sala, $estado);
    }
}
