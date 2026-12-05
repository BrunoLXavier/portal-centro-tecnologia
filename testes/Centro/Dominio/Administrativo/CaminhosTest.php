<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\AberturaDeSc;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\CadastroDeProduto;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Correios;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Pagamentos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Viagens;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Respostas;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class CaminhosTest extends TestCase
{
    #[TestDox('RN-107 e RN-147: Abertura de SC abre um anexo obrigatório por documento e o bloco de entrega')]
    public function testAberturaDeSc(): void
    {
        $respostas = $this->ler(new AberturaDeSc(), []);
        self::assertSame(DocumentosDoAnexo::GRUPOS['obrigatorios'], $this->anexos($respostas, true));
        self::assertArrayHasKey('local_entrega', $respostas->erros);
    }

    #[TestDox('RN-107: Correios com seguro exige valor, remetente, destinatário e CEP')]
    public function testCorreiosComSeguro(): void
    {
        $erros = $this->ler(new Correios(), ['forma_envio' => 'sedex', 'com_ar' => '0', 'seguro' => '1'])->erros;
        foreach (['valor_conteudo', 'remetente', 'destinatario', 'cep', 'descricao_item'] as $campo) {
            self::assertArrayHasKey($campo, $erros);
        }
    }

    #[TestDox('RN-107: Correios sem seguro não pede valor nem CEP; devolução pede a autorização')]
    public function testCorreiosSemSeguroEDevolucao(): void
    {
        $erros = $this->ler(new Correios(), ['forma_envio' => 'devolucao', 'com_ar' => '1', 'seguro' => '0'])->erros;
        self::assertArrayNotHasKey('valor_conteudo', $erros);
        self::assertArrayNotHasKey('cep', $erros);
        self::assertArrayHasKey('autorizacao_postagem', $erros);
    }

    #[TestDox('RN-107: Pagamentos com boleto pede o vencimento e não pede dados bancários')]
    public function testPagamentoComBoleto(): void
    {
        $erros = $this->ler(new Pagamentos(), ['cnpj' => 'firjan_senai', 'forma_pagamento' => 'boleto'])->erros;
        self::assertArrayHasKey('vencimento', $erros);
        self::assertArrayNotHasKey('banco', $erros);
    }

    #[TestDox('RN-111: dados bancários do pagamento são sensíveis')]
    public function testDadosBancariosSensiveis(): void
    {
        $respostas = $this->ler(new Pagamentos(), [
            'cnpj' => 'firjan_senai', 'forma_pagamento' => 'dados_bancarios',
            'banco' => '001', 'agencia' => '1234', 'conta' => '99999-9',
        ]);
        self::assertSame(['banco', 'agencia', 'conta'], $respostas->sensiveis);
    }

    #[TestDox('RN-107 (foco 1): campo de outro desvio, enviado à força, não é gravado')]
    public function testSoOCaminhoEscolhido(): void
    {
        $respostas = $this->ler(new Pagamentos(), [
            'cnpj' => 'firjan_senai', 'forma_pagamento' => 'boleto', 'vencimento' => '2026-12-20', 'banco' => '001',
        ]);
        self::assertArrayNotHasKey('banco', $respostas->valores);
        self::assertSame('2026-12-20', $respostas->valores['vencimento']);
    }

    #[TestDox('RN-107: cadastro de material de consumo pede unidade de medida e link; serviço não')]
    public function testCadastroDeProduto(): void
    {
        $consumo = $this->ler(new CadastroDeProduto(), ['tipo_cadastro' => 'consumo'])->erros;
        $servico = $this->ler(new CadastroDeProduto(), ['tipo_cadastro' => 'servico'])->erros;
        self::assertArrayHasKey('unidade_medida', $consumo);
        self::assertArrayNotHasKey('unidade_medida', $servico);
    }

    #[TestDox('RN-107, RN-111: na viagem, o viajante é sensível e "Outro" meio pula origem e destino da ida')]
    public function testViagens(): void
    {
        $respostas = $this->ler(new Viagens(), [
            'nascimento' => '1990-01-01', 'rg' => '0', 'cpf' => '123.456.789-09', 'meio_ida' => 'outro',
        ]);
        self::assertSame(['nascimento', 'rg', 'cpf'], $respostas->sensiveis);
        self::assertArrayNotHasKey('origem_ida', $respostas->erros);
        self::assertSame(['anuencia_lider'], $this->anexos($respostas, true));
    }

    /** @param array<string, string> $entrada */
    private function ler(Caminho $caminho, array $entrada): Respostas
    {
        $leitura = new Leitura($entrada);
        $caminho->ler($leitura);

        return $leitura->respostas();
    }

    /** @return list<string> */
    private function anexos(Respostas $respostas, bool $obrigatorios): array
    {
        return array_values(array_map(
            static fn (CampoDeAnexo $campo): string => $campo->nome,
            array_filter(
                $respostas->anexos,
                static fn (CampoDeAnexo $campo): bool => $campo->obrigatorio === $obrigatorios
            )
        ));
    }
}
