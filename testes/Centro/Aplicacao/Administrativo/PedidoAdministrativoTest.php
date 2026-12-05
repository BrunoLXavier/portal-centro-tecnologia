<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\OpcoesDoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedidoGuardado;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Malote;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Pagamentos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegistroDeCaminhos;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\CifraDeTeste;

final class PedidoAdministrativoTest extends TestCase
{
    private const SOLICITANTE = [
        'nome' => 'Pessoa Ficticia', 'unidade_id' => '1', 'cargo_id' => '2', 'email' => 'pessoa@exemplo.invalid',
        'coordenacao' => '5',
    ];

    #[TestDox('RN-105, RN-107: pedido de malote completo não tem erros e grava só o caminho do malote')]
    public function testMaloteCompleto(): void
    {
        $pedido = $this->pedido(['tipo' => 'malote', 'caminho' => [
            'remetente' => 'A', 'destinatario' => 'B', 'descricao_item' => 'Docs', 'banco' => '001',
        ]]);
        self::assertSame([], $pedido->erros());
        self::assertArrayNotHasKey('banco', $pedido->respostas->valores);
    }

    #[TestDox('RN-105, RN-134: sem coordenação da unidade e sem tipo, o pedido aponta os dois')]
    public function testSemCoordenacaoETipo(): void
    {
        $erros = $this->pedido(['coordenacao' => '99', 'tipo' => 'nao_existe'])->erros();
        self::assertArrayHasKey('coordenacao', $erros);
        self::assertArrayHasKey('tipo', $erros);
    }

    #[TestDox('RN-134: o pedido guarda a referência e o nome da coordenação escolhida')]
    public function testGuardaCoordenacao(): void
    {
        $pedido = $this->pedido(['tipo' => 'malote']);
        self::assertSame(5, $pedido->coordenacaoId);
        self::assertSame('Coordenacao Exemplo', $pedido->coordenacao);
    }

    #[TestDox('RN-134: unidade sem coordenação não exige o campo e não grava coordenação')]
    public function testUnidadeSemCoordenacao(): void
    {
        $pedido = $this->pedido(['unidade_id' => '2', 'coordenacao' => '', 'tipo' => 'malote']);
        self::assertArrayNotHasKey('coordenacao', $pedido->erros());
        self::assertNull($pedido->coordenacaoId);
        self::assertSame('', $pedido->coordenacao);
    }

    #[TestDox('RN-106: tipo sem caminho registrado não é aceito')]
    public function testTipoSemCaminho(): void
    {
        self::assertArrayHasKey('tipo', $this->pedido(['tipo' => 'viagens'])->erros());
    }

    #[TestDox('RN-111: o pedido guardado leva os dados bancários cifrados, nunca em claro')]
    public function testGuardadoCifraSensiveis(): void
    {
        $pedido = $this->pedido(['tipo' => 'pagamentos', 'caminho' => [
            'cnpj' => 'senai_cetiqt', 'tipo_pagamento' => 'taxas', 'cr_projeto' => '1',
        ]]);
        self::assertSame([], $pedido->erros());
        $comBanco = $this->pedido(['tipo' => 'pagamentos', 'caminho' => [
            'cnpj' => 'firjan_senai', 'tipo_documento' => 'servico', 'numero_documento' => '1',
            'controlados' => 'nao_se_aplica', 'forma_pagamento' => 'dados_bancarios', 'banco' => '001',
            'agencia' => '1', 'conta' => '2', 'rubrica' => '7', 'tipo_despesa' => 'pedido_compras',
            'numero_pedido_compras' => '3', 'problema_fornecedor' => '0', 'centro_custo' => '8',
            'item_contabil' => '1', 'classe_valor' => '2',
        ]]);
        $guardado = PedidoGuardado::de($comBanco, new CifraDeTeste());
        self::assertSame(['banco', 'agencia', 'conta'], $guardado->cifrados);
        self::assertStringStartsWith('cifrado:', $guardado->respostas['banco']);
        self::assertNotSame('001', $guardado->respostas['banco']);
    }

    /** @param array<string, mixed> $campos */
    private function pedido(array $campos): PedidoAdministrativo
    {
        $opcoes = new OpcoesDoAdministrativo(
            [Lista::Rubricas->value => [7], Lista::CentrosCusto->value => [8]],
            [1 => [5 => 'Coordenacao Exemplo']]
        );

        return new PedidoAdministrativo(
            $campos + self::SOLICITANTE,
            new RegistroDeCaminhos(new Malote(), new Pagamentos()),
            $opcoes
        );
    }
}
