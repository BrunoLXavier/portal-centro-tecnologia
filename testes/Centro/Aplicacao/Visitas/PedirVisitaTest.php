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
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\AvisosEmMemoria;
use Testes\Centro\Apoio\RespostasOutroEmMemoria;

final class PedirVisitaTest extends TestCase
{
    private const SALA = 2;
    private const TIPO_PADRAO = 9;
    private const CHAVE = 'navegador-a';
    private const APROVADA = 1;

    private RepositorioDeVisitasEmMemoria $repositorio;
    private RegistroDeEnviosEmMemoria $envios;
    private RelogioFixo $relogio;
    private PedirVisita $pedir;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
        $this->envios = new RegistroDeEnviosEmMemoria();
        // Segunda, 7 de dezembro de 2026; o pedido padrão é para quinta, dia 10.
        $this->relogio = new RelogioFixo('2026-12-07 10:00');
        $this->pedir = new PedirVisita(
            $this->repositorio,
            new LimitadorDeEnvios($this->envios, 10, 10),
            $this->relogio,
            new OpcoesDoPedido(new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5])),
            new AvisarAdministracao(new AvisosEmMemoria(), new EnderecosDosAvisos('', '', ''), $this->repositorio),
            new RespostasOutroEmMemoria()
        );
        $this->repositorio->guardar($this->gravada(self::APROVADA, '14:30', '17:00', EstadoVisita::Aprovada));
        $this->repositorio->organizacoes[self::APROVADA] = 'Laboratório parceiro';
    }

    #[TestDox('RN-15: pedido sobre visita só solicitada não mostra conflito')]
    public function testSoSolicitadaNaoConflita(): void
    {
        $this->repositorio->guardar($this->gravada(2, '09:00', '11:00', EstadoVisita::Solicitada));
        $resultado = $this->enviar(['inicio' => '09:30', 'fim' => '10:30']);
        self::assertTrue($resultado->foiEnviado());
        self::assertSame([], $resultado->conflitos);
    }

    #[TestDox('Chamado 22: sala ocupada por aprovada recusa o pedido de quem não é gerente')]
    public function testSalaOcupadaSemGerente(): void
    {
        $resultado = $this->enviar(['inicio' => '14:00', 'fim' => '16:00'], new Conta(7, 'Analista'));
        self::assertSame(['sala_id'], $this->chaves($resultado));
        self::assertCount(1, $this->repositorio->visitas);
    }

    #[TestDox('RN-15: pedido do gerente sobre aprovada devolve conflito e não grava sem confirmação')]
    public function testAprovadaConflita(): void
    {
        $resultado = $this->enviar(['inicio' => '14:00', 'fim' => '16:00'], new Conta(5, 'Gerente'));
        self::assertTrue($resultado->esperaConfirmacao());
        self::assertCount(1, $resultado->conflitos);
        self::assertTrue($resultado->conflitos[0]->conflito);
        self::assertSame('Sala ' . self::SALA, $resultado->conflitos[0]->sala);
        self::assertSame('14:30', $resultado->conflitos[0]->intervalo->inicio->format('H:i'));
        self::assertCount(1, $this->repositorio->visitas);
        self::assertSame([], $this->envios->envios, 'o aviso não conta como envio');
    }

    #[TestDox('RN-15: pedido sobre aprovada grava com confirmação e guarda o conflito aceito')]
    public function testAprovadaConfirmada(): void
    {
        $resultado = $this->enviar(['inicio' => '14:00', 'fim' => '16:00'], new Conta(5, ' gerente '), true);
        self::assertTrue($resultado->foiEnviado());
        self::assertNotNull($resultado->id);
        self::assertCount(1, $resultado->conflitos);
        self::assertSame(EstadoVisita::Solicitada, $this->repositorio->visitas[$resultado->id]->estado());
    }

    #[TestDox('RN-15: recusada, cancelada, sala sem preferência e horário encostado não conflitam')]
    public function testSemConflito(): void
    {
        $this->repositorio->guardar($this->gravada(3, '09:00', '11:00', EstadoVisita::Recusada));
        $this->repositorio->guardar($this->gravada(4, '11:00', '12:00', EstadoVisita::Cancelada));
        self::assertSame([], $this->enviar(['inicio' => '09:00', 'fim' => '12:00'])->conflitos);
        self::assertSame([], $this->enviar(['inicio' => '14:00', 'fim' => '16:00', 'sala_id' => ''])->conflitos);
        self::assertSame([], $this->enviar(['inicio' => '17:00', 'fim' => '18:00'])->conflitos);
        self::assertSame([], $this->enviar(['data' => '2026-12-11', 'inicio' => '14:00', 'fim' => '16:00'])->conflitos);
    }

    #[TestDox('RN-21, chamado 20: pedido gravado como solicitada, origem site, com o tipo escolhido')]
    public function testGravadoComoSolicitada(): void
    {
        $id = (int) $this->enviar()->id;
        $dados = $this->repositorio->dados[$id];
        self::assertSame(OrigemVisita::Site, $this->repositorio->origens[$id]);
        self::assertSame(EstadoVisita::Solicitada, $dados->estado);
        self::assertSame(self::TIPO_PADRAO, $dados->tipoSolicitacaoId);
        self::assertSame('Pessoa Exemplo F', $dados->demandante);
        self::assertSame('pessoa.f@exemplo.invalid', $dados->email);
        self::assertSame(self::SALA, $dados->salaId);
        self::assertSame('', $dados->observacoes);
    }

    #[TestDox('RN-21: pedido logado grava registrado_por; anônimo grava nulo')]
    public function testRegistradoPor(): void
    {
        $logado = (int) $this->enviar([], new Conta(42))->id;
        $anonimo = (int) $this->enviar(['inicio' => '08:00', 'fim' => '09:00'])->id;
        self::assertSame(42, $this->repositorio->dados[$logado]->registradoPor);
        self::assertNull($this->repositorio->dados[$anonimo]->registradoPor);
    }

    #[TestDox('RN-05, RN-181: da lista e, com "Outra", digitadas, uma por linha, sem vazias nem repetidas')]
    public function testNaoEstaNaLista(): void
    {
        $id = (int) $this->enviar([
            'organizacoes' => ['11', '12', '11', '0', 'outro'],
            'organizacoes_texto' => "  Empresa nova de energia \n\nStartup de sensores\nStartup de sensores",
            'objetivo_id' => '5',
            'objetivo_texto' => 'ignorado porque escolheu uma opção',
        ])->id;
        $dados = $this->repositorio->dados[$id];
        self::assertSame([11, 12], $dados->organizacoes);
        self::assertSame(['Empresa nova de energia', 'Startup de sensores'], $dados->organizacoesTexto);
        self::assertSame(5, $dados->objetivoId);
        self::assertNull($dados->objetivoTexto);
    }

    #[TestDox('RN-04: "Não está na lista" sem texto, ou com mais de 150 caracteres, é recusado')]
    public function testNaoEstaNaListaSemTexto(): void
    {
        $sem = $this->enviar(['organizacoes' => [], 'organizacoes_texto' => ' ']);
        $longo = $this->enviar(['objetivo_id' => '-1', 'objetivo_texto' => str_repeat('x', 151)]);
        $organizacaoLonga = $this->enviar(['organizacoes' => ['outro'], 'organizacoes_texto' => str_repeat('x', 151)]);
        self::assertArrayHasKey('organizacoes', $sem->erros);
        self::assertArrayHasKey('organizacoes_texto', $organizacaoLonga->erros);
        self::assertArrayHasKey('objetivo_texto', $longo->erros);
        self::assertCount(1, $this->repositorio->visitas);
    }

    #[TestDox('RN-01: todos os campos são obrigatórios, menos a sala')]
    public function testObrigatorios(): void
    {
        $resultado = $this->enviar([
            'organizacoes' => [],
            'objetivo_id' => '',
            'unidade_id' => '',
            'demandante' => ' ',
            'cargo_id' => '',
            'email' => '',
            'sala_id' => '',
        ]);
        self::assertFalse($resultado->foiEnviado());
        self::assertSame(
            ['cargo_id', 'demandante', 'email', 'objetivo_id', 'organizacoes', 'unidade_id'],
            $this->chaves($resultado)
        );
        self::assertCount(1, $this->repositorio->visitas);
    }

    #[TestDox('RN-24: e-mail sem formato válido é recusado')]
    public function testEmailInvalido(): void
    {
        foreach (['pessoa.exemplo.invalid', 'pessoa@', str_repeat('a', 140) . '@exemplo.invalid'] as $email) {
            self::assertArrayHasKey('email', $this->enviar(['email' => $email])->erros, $email);
        }
    }

    #[TestDox('RN-13: data passada, sábado, fora do funcionamento e fim antes do início são recusados')]
    public function testDataEHorario(): void
    {
        self::assertArrayHasKey('inicio_em', $this->enviar(['data' => '2026-12-04'])->erros);
        self::assertArrayHasKey('inicio_em', $this->enviar(['data' => '2026-12-12'])->erros);
        self::assertArrayHasKey('inicio_em', $this->enviar(['data' => '2026-02-30'])->erros);
        self::assertArrayHasKey('inicio_em', $this->enviar(['inicio' => '07:30', 'fim' => '09:00'])->erros);
        self::assertArrayHasKey('inicio_em', $this->enviar(['inicio' => '10:15', 'fim' => '11:00'])->erros);
        self::assertArrayHasKey('fim_em', $this->enviar(['inicio' => '11:00', 'fim' => '10:00'])->erros);
        self::assertTrue($this->enviar(['data' => '2026-12-07', 'inicio' => '08:00', 'fim' => '09:00'])->foiEnviado());
    }

    #[TestDox('RN-23: campo escondido preenchido não grava e responde enviado')]
    public function testArmadilha(): void
    {
        $resultado = $this->enviar([PedidoDeVisita::ARMADILHA => 'https://exemplo.invalid', 'email' => 'x']);
        self::assertTrue($resultado->foiEnviado());
        self::assertNull($resultado->id);
        self::assertSame([], $resultado->conflitos);
        self::assertCount(1, $this->repositorio->visitas);
        self::assertSame([], $this->envios->envios);
    }

    #[TestDox('RN-23: 11º envio do mesmo navegador em 10 minutos é bloqueado')]
    public function testOnzeEnvios(): void
    {
        for ($envio = 1; $envio <= 10; $envio++) {
            self::assertTrue($this->enviarNoHorarioLivre($envio)->foiEnviado(), "envio {$envio}");
        }
        $bloqueado = $this->enviarNoHorarioLivre(11);
        self::assertTrue($bloqueado->foiBloqueado());
        self::assertCount(11, $this->repositorio->visitas);
        $this->relogio->avancar('+10 minutes 1 second');
        self::assertTrue($this->enviarNoHorarioLivre(11)->foiEnviado());
    }

    #[TestDox('RN-23: outro cookie no mesmo IP passa (ponto 4)')]
    public function testOutroNavegador(): void
    {
        for ($envio = 1; $envio <= 10; $envio++) {
            $this->enviarNoHorarioLivre($envio);
        }
        self::assertTrue($this->enviarNoHorarioLivre(11, 'navegador-b')->foiEnviado());
    }

    #[TestDox('RN-23: envio inválido não conta no limite e logado não tem limite')]
    public function testQuemNaoConta(): void
    {
        for ($envio = 1; $envio <= 12; $envio++) {
            self::assertArrayHasKey('email', $this->enviar(['email' => 'errado'])->erros);
        }
        self::assertSame([], $this->envios->envios);
        for ($envio = 1; $envio <= 10; $envio++) {
            $this->enviarNoHorarioLivre($envio);
        }
        self::assertTrue($this->enviarNoHorarioLivre(11)->foiBloqueado());
        self::assertTrue($this->enviarNoHorarioLivre(11, self::CHAVE, new Conta(7))->foiEnviado());
        self::assertCount(10, $this->envios->envios);
    }

    private function enviarNoHorarioLivre(
        int $ordem,
        string $chave = self::CHAVE,
        ?Conta $conta = null
    ): ResultadoDoPedido {
        $data = (new DateTimeImmutable('2026-12-14'))->modify('+' . ($ordem - 1) . ' weekdays')->format('Y-m-d');

        return $this->enviar(['data' => $data], $conta, false, $chave);
    }

    /** @param array<string, mixed> $campos */
    private function enviar(
        array $campos = [],
        ?Conta $conta = null,
        bool $mesmoComConflito = false,
        string $chave = self::CHAVE
    ): ResultadoDoPedido {
        $campos += [
            'data' => '2026-12-10',
            'inicio' => '10:00',
            'fim' => '12:00',
            'sala_id' => (string) self::SALA,
            'tipo_id' => (string) self::TIPO_PADRAO,
            'organizacoes' => ['11'],
            'objetivo_id' => '21',
            'unidade_id' => '31',
            'demandante' => 'Pessoa Exemplo F',
            'cargo_id' => '41',
            'email' => 'pessoa.f@exemplo.invalid',
            'procedencia' => 'nacional',
            'area_interesse_id' => '51',
            'iniciativa' => 'interna',
            'pessoas' => '5',
            'ciente' => '1',
            PedidoDeVisita::ARMADILHA => '',
        ];
        $campos += [
            'inicio_em' => "{$campos['data']} {$campos['inicio']}",
            'fim_em' => "{$campos['data']} {$campos['fim']}",
        ];

        return $this->pedir->executar(new PedidoDeVisita($campos), $conta, $mesmoComConflito, $chave);
    }

    /** @return list<string> */
    private function chaves(ResultadoDoPedido $resultado): array
    {
        $chaves = array_keys($resultado->erros);
        sort($chaves);

        return $chaves;
    }

    private function gravada(int $id, string $inicio, string $fim, EstadoVisita $estado): Visita
    {
        return new Visita($id, new Intervalo(
            new DateTimeImmutable("2026-12-10 {$inicio}"),
            new DateTimeImmutable("2026-12-10 {$fim}")
        ), self::SALA, $estado);
    }
}
