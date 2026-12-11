<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RegistrarVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RegistrarVisitaTest extends TestCase
{
    private const SALA = 3;

    private RepositorioDeVisitasEmMemoria $repositorio;
    private RegistrarVisita $registrar;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
        $this->registrar = new RegistrarVisita(
            $this->repositorio,
            new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5]),
            new DetectorDeConflito()
        );
        $this->repositorio->guardar($this->gravada(1, '14:30', '17:00', EstadoVisita::Aprovada));
    }

    #[TestDox('RN-16: salvar com conflito sem confirmação devolve conflito e não grava')]
    public function testConflitoSemConfirmacao(): void
    {
        $resultado = $this->registrar->executar($this->dados(['inicio' => '16:00', 'fim' => '17:30']), false);
        self::assertTrue($resultado->esperaConfirmacao());
        self::assertFalse($resultado->foiSalvo());
        self::assertSame([1], array_map(static fn (Visita $v): ?int => $v->id, $resultado->conflitos));
        self::assertCount(1, $this->repositorio->visitas);
    }

    #[TestDox('RN-16: salvar mesmo assim grava e devolve o conflito aceito')]
    public function testConflitoConfirmado(): void
    {
        $resultado = $this->registrar->executar($this->dados(['inicio' => '16:00', 'fim' => '17:30']), true);
        self::assertTrue($resultado->foiSalvo());
        self::assertCount(1, $resultado->conflitos);
        self::assertCount(2, $this->repositorio->visitas);
    }

    #[TestDox('RN-16: conflito com visita solicitada também é avisado à administração')]
    public function testConflitoComSolicitada(): void
    {
        $this->repositorio->guardar($this->gravada(2, '09:00', '10:00', EstadoVisita::Solicitada));
        $resultado = $this->registrar->executar($this->dados(['inicio' => '09:30', 'fim' => '10:30']), false);
        self::assertTrue($resultado->esperaConfirmacao());
    }

    #[TestDox('RN-14: horário encostado salva sem aviso')]
    public function testEncostada(): void
    {
        $resultado = $this->registrar->executar($this->dados(['inicio' => '17:00', 'fim' => '18:00']), false);
        self::assertTrue($resultado->foiSalvo());
        self::assertSame([], $resultado->conflitos);
    }

    #[TestDox('6.1: visita registrada pela administração tem origem "Registrado pela administração"')]
    public function testOrigem(): void
    {
        $id = $this->registrar->executar($this->dados(), false)->id;
        self::assertSame(OrigemVisita::Administracao, $this->repositorio->origens[(int) $id]);
    }

    #[TestDox('RN-13, RN-199: horário fora da grade é inválido e não grava')]
    public function testForaDaGrade(): void
    {
        $resultado = $this->registrar->executar($this->dados(['inicio' => '10:15']), true);
        self::assertArrayHasKey('dias', $resultado->erros);
        self::assertCount(1, $this->repositorio->visitas);
    }

    #[TestDox('RN-13, RN-199: fim antes do início é inválido')]
    public function testFimAntes(): void
    {
        $resultado = $this->registrar->executar($this->dados(['inicio' => '11:00', 'fim' => '10:00']), true);
        self::assertArrayHasKey('dias', $resultado->erros);
    }

    #[TestDox('RN-13, RN-199: sábado é inválido')]
    public function testSabado(): void
    {
        $resultado = $this->registrar->executar($this->dados(['data' => '2026-12-05']), true);
        self::assertArrayHasKey('dias', $resultado->erros);
    }

    #[TestDox('RN-11: registrar recusada sem motivo é inválido')]
    public function testRecusaSemMotivo(): void
    {
        $this->repositorio->guardar($this->gravada(2, '09:00', '10:00', EstadoVisita::Solicitada));
        $resultado = $this->registrar->executar($this->dados(['id' => 2, 'estado' => 'recusada']), true);
        self::assertArrayHasKey('motivo_id', $resultado->erros);
    }

    #[TestDox('RN-10: editar não pula estados (solicitada não vira realizada)')]
    public function testEdicaoForaDoFluxo(): void
    {
        $this->repositorio->guardar($this->gravada(2, '09:00', '10:00', EstadoVisita::Solicitada));
        $resultado = $this->registrar->executar($this->dados(['id' => 2, 'estado' => 'realizada']), true);
        self::assertArrayHasKey('estado', $resultado->erros);
    }

    #[TestDox('6.1: visita nova entra como solicitada ou aprovada')]
    public function testNovaRealizada(): void
    {
        $resultado = $this->registrar->executar($this->dados(['estado' => 'realizada']), true);
        self::assertArrayHasKey('estado', $resultado->erros);
    }

    #[TestDox('6.1: e-mail de contato com formato inválido é recusado')]
    public function testEmail(): void
    {
        $resultado = $this->registrar->executar($this->dados(['email' => 'pessoa.exemplo.invalid']), true);
        self::assertArrayHasKey('email', $resultado->erros);
    }

    #[TestDox('RN-04, RN-05: visita com só organizações digitadas é válida; sem nenhuma, não')]
    public function testOrganizacaoTexto(): void
    {
        $resultado = $this->registrar->executar(
            $this->dados(['organizacoes' => [], 'organizacoes_texto' => 'Startup de sensores']),
            false
        );
        self::assertTrue($resultado->foiSalvo());
        $semNada = $this->registrar->executar($this->dados(['organizacoes' => []]), false);
        self::assertArrayHasKey('organizacoes', $semNada->erros);
    }

    /** @param array<string, mixed> $campos */
    private function dados(array $campos = []): DadosDaVisita
    {
        $campos += [
            'data' => '2026-12-03',
            'inicio' => '10:00',
            'fim' => '11:00',
            'estado' => 'aprovada',
            'sala_id' => self::SALA,
            'organizacoes' => [9],
            'demandante' => 'Pessoa Exemplo D',
            'email' => 'pessoa.d@exemplo.invalid',
        ];

        return new DadosDaVisita($campos + [
            'inicio_em' => "{$campos['data']} {$campos['inicio']}",
            'fim_em' => "{$campos['data']} {$campos['fim']}",
        ]);
    }

    private function gravada(int $id, string $inicio, string $fim, EstadoVisita $estado): Visita
    {
        return new Visita($id, new Intervalo(
            new DateTimeImmutable("2026-12-03 {$inicio}"),
            new DateTimeImmutable("2026-12-03 {$fim}")
        ), self::SALA, $estado);
    }
}
