<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Administrativo;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AdministrativoResumido;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\AnexoGuardado;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\ArquivosDoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\DocumentosQueFaltam;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\GuardaDoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\AberturaDeSc;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegistroDeCaminhos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\AdministrativosEmMemoria;
use Testes\Centro\Apoio\CifraDeTeste;
use Testes\Centro\Apoio\PredioEmMemoria;

final class DocumentosQueFaltamTest extends TestCase
{
    #[TestDox('RN-147: "Enviar o que falta" lista os documentos obrigatórios sem arquivo, na ordem do caminho')]
    public function testFaltamOsSemArquivo(): void
    {
        self::assertSame(
            ['sc_ficha_produto', 'sc_justificativa_tecnica', 'sc_atesto_saldo', 'sc_justificativa_preco'],
            $this->faltam('sc_contrato', 'sc_tr', 'outros_anexos')
        );
    }

    #[TestDox('RN-147: no pedido de antes da 1.24.0, os arquivos do grupo valem por todos os documentos dele')]
    public function testGrupoAntigoContaComoEntregue(): void
    {
        self::assertSame([], $this->faltam('obrigatorios'));
    }

    /** @return list<string> */
    private function faltam(string ...$campos): array
    {
        $anexos = array_map(
            static fn (string $campo, int $id): AnexoGuardado => new AnexoGuardado(
                $id,
                1,
                $campo,
                0,
                $campo . '.pdf',
                'arquivo-' . $id,
                'application/pdf',
                10
            ),
            $campos,
            array_keys($campos)
        );
        $arquivos = $this->createStub(ArquivosDoAdministrativo::class);
        $arquivos->method('doPedido')->willReturn($anexos);
        $guarda = new GuardaDoAdministrativo(
            new RegistroDeCaminhos(new AberturaDeSc()),
            new AdministrativosEmMemoria(),
            $arquivos,
            $this->createStub(RepositorioDeOpcoes::class),
            new CifraDeTeste(),
            new PredioEmMemoria()
        );
        $pedido = new AdministrativoResumido(
            1,
            TipoAdministrativo::AberturaSc,
            new DateTimeImmutable('2026-12-05 10:00'),
            EstadoAdministrativo::Recebido,
            null
        );

        return (new DocumentosQueFaltam($guarda))->executar($pedido);
    }
}
