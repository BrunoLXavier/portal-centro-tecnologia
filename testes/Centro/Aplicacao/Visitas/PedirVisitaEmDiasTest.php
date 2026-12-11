<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarAdministracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDosAvisos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\OpcoesDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedirVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\AvisosEmMemoria;
use Testes\Centro\Apoio\RespostasOutroEmMemoria;

/** Pedir visita com vários dias (RN-199, RN-200) e organizações em linhas (RN-201). */
final class PedirVisitaEmDiasTest extends TestCase
{
    private RepositorioDeVisitasEmMemoria $repositorio;
    private PedirVisita $pedir;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
        // Segunda, 7 de dezembro de 2026; a sala está ocupada na quinta, dia 10, das 14h30 às 17h.
        $this->pedir = new PedirVisita(
            $this->repositorio,
            new LimitadorDeEnvios(new RegistroDeEnviosEmMemoria(), 10, 10),
            new RelogioFixo('2026-12-07 10:00'),
            new OpcoesDoPedido(new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5])),
            new AvisarAdministracao(new AvisosEmMemoria(), new EnderecosDosAvisos('', '', ''), $this->repositorio),
            new RespostasOutroEmMemoria()
        );
        $this->repositorio->guardar(new Visita(1, new Intervalo(
            new DateTimeImmutable('2026-12-10 14:30'),
            new DateTimeImmutable('2026-12-10 17:00')
        ), PedidoDeVisitaDeTeste::SALA, EstadoVisita::Aprovada));
        $this->repositorio->organizacoes[1] = 'Laboratório parceiro';
    }

    #[TestDox('RN-199: vários dias, cada um com o seu horário; a visita vai do começo do primeiro ao fim do último')]
    public function testVariosDias(): void
    {
        $dias = [['2026-12-09 09:00', '2026-12-09 12:00'], ['2026-12-11 14:00', '2026-12-11 16:00']];
        $dados = $this->repositorio->dados[(int) $this->enviar(['dias_em' => $dias])->id];

        self::assertSame($dias, $dados->dias);
        self::assertSame('2026-12-09 09:00', $dados->inicioEm);
        self::assertSame('2026-12-11 16:00', $dados->fimEm);
    }

    #[TestDox('RN-199: data repetida recusa o pedido em "dias", com o número do dia')]
    public function testDiaRepetido(): void
    {
        $resultado = $this->enviar(['dias_em' => [
            ['2026-12-09 09:00', '2026-12-09 10:00'],
            ['2026-12-09 14:00', '2026-12-09 15:00'],
        ]]);

        self::assertSame(['dias'], array_keys($resultado->erros));
        self::assertStringStartsWith('Dia 2: ', $resultado->erros['dias']);
    }

    #[TestDox('RN-200: a sala ocupada no dia entre os dias pedidos não conflita; ocupada num dos dias, conflita')]
    public function testConflitoPorDia(): void
    {
        $gerente = new Conta(5, 'Gerente');
        $entre = $this->enviar(['dias_em' => [
            ['2026-12-09 14:00', '2026-12-09 16:00'],
            ['2026-12-11 14:00', '2026-12-11 16:00'],
        ]], $gerente);
        $noDia = $this->enviar(['dias_em' => [
            ['2026-12-10 14:00', '2026-12-10 16:00'],
            ['2026-12-11 08:00', '2026-12-11 09:00'],
        ]], $gerente);

        self::assertTrue($entre->foiEnviado());
        self::assertSame([], $entre->conflitos);
        self::assertTrue($noDia->esperaConfirmacao());
    }

    #[TestDox('RN-201: cada organização diz de onde vem; a visita é internacional se alguma for')]
    public function testProcedenciaPorOrganizacao(): void
    {
        $faltando = $this->enviar(['linhas_organizacoes' => [
            ['organizacao' => '11', 'procedencia' => 'nacional'],
            ['organizacao' => '12', 'procedencia' => ''],
        ]]);
        $dados = $this->repositorio->dados[(int) $this->enviar(['linhas_organizacoes' => [
            ['organizacao' => '11', 'procedencia' => 'nacional'],
            ['organizacao' => 'outro', 'texto' => 'Empresa Exemplo', 'procedencia' => 'internacional'],
        ]])->id];

        self::assertSame(['procedencia'], array_keys($faltando->erros));
        self::assertSame('internacional', $dados->organizacoesDoPedido->procedencia());
        self::assertSame([11], $dados->organizacoes);
        self::assertSame(['Empresa Exemplo'], $dados->organizacoesTexto);
    }

    /** @param array<string, mixed> $campos */
    private function enviar(array $campos, ?Conta $conta = null): ResultadoDoPedido
    {
        $pedido = new PedidoDeVisita(PedidoDeVisitaDeTeste::campos($campos));

        return $this->pedir->executar($pedido, $conta, false, 'navegador-a');
    }
}
