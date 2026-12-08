<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\AvisarAdministracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Avisos\EnderecosDosAvisos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Conta;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\EnvioDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\OpcoesDoPedido;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeEvento;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedirEvento;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\RegraDosDocumentos;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\AvisosEmMemoria;
use Testes\Centro\Apoio\RespostasOutroEmMemoria;

final class PedirEventoTest extends TestCase
{
    private const SALA = 2;
    private const MEGABYTE = RegraDosDocumentos::MEGABYTE;

    private RepositorioDeVisitasEmMemoria $repositorio;
    private AnexosEmMemoria $anexos;
    private AvisosEmMemoria $avisos;
    private PedirEvento $pedir;

    protected function setUp(): void
    {
        $this->repositorio = new RepositorioDeVisitasEmMemoria();
        $this->anexos = new AnexosEmMemoria();
        $this->avisos = new AvisosEmMemoria();
        $this->pedir = new PedirEvento(
            $this->repositorio,
            new LimitadorDeEnvios(new RegistroDeEnviosEmMemoria(), 10, 10),
            new RelogioFixo('2026-12-07 10:00'),
            new OpcoesDoPedido(new GradeDeHorarios('08:00', '18:00', [1, 2, 3, 4, 5])),
            new AvisarAdministracao(
                $this->avisos,
                new EnderecosDosAvisos('', '', 'administracao@exemplo.invalid'),
                $this->repositorio
            ),
            $this->anexos,
            new RespostasOutroEmMemoria()
        );
    }

    #[TestDox('RN-21, RN-25: o evento entra como solicitado, com natureza de evento, origem site e a conta')]
    public function testGravadoComoEvento(): void
    {
        $id = (int) $this->enviar([], [], new Conta(42))->id;
        $dados = $this->repositorio->dados[$id];
        self::assertSame(NaturezaPedido::Evento, $dados->natureza);
        self::assertSame(EstadoVisita::Solicitada, $dados->estado);
        self::assertSame(OrigemVisita::Site, $this->repositorio->origens[$id]);
        self::assertSame(42, $dados->registradoPor);
        self::assertSame('Semana de inovação', $dados->detalhes->eventoNome);
        self::assertSame([7, 8], $dados->detalhes->escolhas['publicos']);
        self::assertSame('2026-12-10 09:00', $dados->inicioEm);
    }

    #[TestDox('RN-27: nome, descrição, cronograma e ao menos um público são obrigatórios')]
    public function testCamposDoEvento(): void
    {
        $resultado = $this->enviar([
            'evento_nome' => str_repeat('x', 256),
            'evento_descricao' => ' ',
            'evento_cronograma' => '',
            'publicos' => [],
        ]);
        self::assertSame(
            ['evento_cronograma', 'evento_descricao', 'evento_nome', 'publicos'],
            $this->chaves($resultado)
        );
        self::assertSame([], $this->repositorio->visitas);
    }

    #[TestDox('RN-49: os documentos enviados são guardados com o pedido; campo vazio não conta')]
    public function testGuardaOsDocumentos(): void
    {
        $id = (int) $this->enviar([], [
            new DocumentoDeTeste('programa.pdf'),
            new DocumentoDeTeste('', 0, null, false),
            new DocumentoDeTeste('planta.png', 2048, 'image/png'),
        ])->id;
        self::assertSame(['programa.pdf', 'planta.png'], array_map(
            static fn (DocumentoGuardado $documento): string => $documento->nomeOriginal,
            $this->anexos->daVisita($id)
        ));
    }

    #[TestDox('RN-49: recusa o sexto documento e não grava nada')]
    public function testSextoDocumento(): void
    {
        $documentos = array_map(
            static fn (int $n): DocumentoDeTeste => new DocumentoDeTeste("anexo-{$n}.pdf"),
            range(1, RegraDosDocumentos::MAXIMO_DE_ARQUIVOS + 1)
        );
        $resultado = $this->enviar([], $documentos);
        self::assertSame('Envie no máximo 5 arquivos.', $resultado->erros['documentos']);
        self::assertSame([], $this->repositorio->visitas);
        self::assertSame([], $this->anexos->guardados);
    }

    #[TestDox('RN-49: recusa pelo tipo real, pelo tamanho e o envio que falhou, dizendo qual arquivo')]
    public function testDocumentoRecusado(): void
    {
        $casos = [
            'O arquivo falso.pdf não é PDF' => new DocumentoDeTeste('falso.pdf', 10, 'text/plain'),
            'O arquivo grande.pdf passa de 10 MB' => new DocumentoDeTeste('grande.pdf', 11 * self::MEGABYTE),
            'O arquivo enorme.pdf passa de 10 MB' => new DocumentoDeTeste('enorme.pdf', 0, null, true, true, true),
            'O arquivo partido.pdf não chegou inteiro' => new DocumentoDeTeste('partido.pdf', 0, null, true, true),
        ];
        foreach ($casos as $inicio => $documento) {
            self::assertStringStartsWith($inicio, $this->enviar([], [$documento])->erros['documentos'] ?? '');
        }
        self::assertSame([], $this->repositorio->visitas);
    }

    #[TestDox('RN-62: o evento pedido avisa a administração, com os pedidos que disputam a sala')]
    public function testAvisaAAdministracao(): void
    {
        $this->repositorio->guardar(new Visita(1, new Intervalo(
            new DateTimeImmutable('2026-12-10 08:00'),
            new DateTimeImmutable('2026-12-10 10:00')
        ), self::SALA, EstadoVisita::Solicitada));
        $id = (int) $this->enviar()->id;
        self::assertSame(
            [['visita' => $id, 'conflitos' => 1, 'para' => 'administracao@exemplo.invalid']],
            $this->avisos->visitas
        );
    }

    #[TestDox('RN-23: a armadilha responde enviado sem gravar o pedido nem os documentos')]
    public function testArmadilha(): void
    {
        $resultado = $this->enviar([PedidoDeVisita::ARMADILHA => 'robô'], [new DocumentoDeTeste('a.pdf')]);
        self::assertTrue($resultado->foiEnviado());
        self::assertSame([], $this->repositorio->visitas);
        self::assertSame([], $this->anexos->guardados);
        self::assertSame([], $this->avisos->visitas);
    }

    /**
     * @param array<string, mixed> $campos
     * @param list<DocumentoDeTeste> $documentos
     */
    private function enviar(array $campos = [], array $documentos = [], ?Conta $conta = null): ResultadoDoPedido
    {
        $campos += [
            'inicio_em' => '10/12/2026 09:00',
            'fim_em' => '10/12/2026 12:00',
            'sala_id' => (string) self::SALA,
            'evento_nome' => 'Semana de inovação',
            'evento_descricao' => 'Palestras e oficinas',
            'evento_cronograma' => '9h abertura; 10h oficinas',
            'publicos' => ['7', '8'],
            'iniciativa' => 'cliente',
            'demandante' => 'Pessoa Exemplo E',
            'unidade_id' => '31',
            'cargo_id' => '41',
            'email' => 'pessoa.e@exemplo.invalid',
            'pessoas' => '40',
            'ciente' => PedidoDeVisita::SIM,
            PedidoDeVisita::ARMADILHA => '',
        ];

        $envio = new EnvioDoPedido('navegador-a', false);

        return $this->pedir->executar(new PedidoDeEvento($campos), $documentos, $conta, $envio);
    }

    /** @return list<string> */
    private function chaves(ResultadoDoPedido $resultado): array
    {
        $chaves = array_keys($resultado->erros);
        sort($chaves);

        return $chaves;
    }
}
