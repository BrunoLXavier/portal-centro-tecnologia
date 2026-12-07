<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Contas;

use Firjan\Component\Centro\Administrator\Aplicacao\Contas\EntrarComMicrosoft;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\ResultadoDaEntrada;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\SituacaoDaEntrada;
use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\ContasEmMemoria;

final class EntrarComMicrosoftTest extends TestCase
{
    private const DIRETORIO = 'd0000000-0000-0000-0000-000000000001';

    #[TestDox('RN-175: sem conta, nasce uma no grupo Registrado, ligada ao oid')]
    public function testCriaConta(): void
    {
        $contas = new ContasEmMemoria();
        $resultado = $this->entrar($contas, self::identidade('oid-1', 'Nova@Firjan.com.br'));

        self::assertSame(SituacaoDaEntrada::Entrou, $resultado->situacao);
        $conta = $contas->contas[$resultado->conta];
        self::assertSame('Registrado', $conta['grupo']);
        self::assertSame('oid-1', $conta['oid']);
        self::assertSame('nova@firjan.com.br', $conta['email']);
    }

    #[TestDox('RN-175: a conta que já existe é achada pelo e-mail, sem diferenciar maiúsculas, e ligada')]
    public function testLigaContaExistente(): void
    {
        $contas = (new ContasEmMemoria())->comConta(7, 'Pessoa@firjan.com.br');
        $resultado = $this->entrar($contas, self::identidade('oid-7', 'pessoa@FIRJAN.com.br'));

        self::assertSame(SituacaoDaEntrada::Entrou, $resultado->situacao);
        self::assertSame(7, $resultado->conta);
        self::assertSame('oid-7', $contas->contas[7]['oid']);
        self::assertSame('Contribuidor', $contas->contas[7]['grupo']);
        self::assertCount(1, $contas->contas);
    }

    #[TestDox('RN-175: com o oid já ligado, acha a conta mesmo com o e-mail trocado na Microsoft')]
    public function testAchaPeloOid(): void
    {
        $contas = (new ContasEmMemoria())->comConta(7, 'antigo@firjan.com.br', false, 'oid-7');
        $resultado = $this->entrar($contas, self::identidade('oid-7', 'novo@firjan.com.br'));

        self::assertSame(7, $resultado->conta);
        self::assertCount(1, $contas->contas);
    }

    #[TestDox('RN-177: nome e e-mail são regravados com os da Microsoft a cada entrada')]
    public function testRegravaNomeEEmail(): void
    {
        $contas = (new ContasEmMemoria())->comConta(7, 'antigo@firjan.com.br', false, 'oid-7');
        $this->entrar($contas, self::identidade('oid-7', 'novo@firjan.com.br', 'Nome Novo'));

        self::assertSame('Nome Novo', $contas->contas[7]['nome']);
        self::assertSame('novo@firjan.com.br', $contas->contas[7]['email']);
    }

    #[TestDox('RN-175: conta bloqueada não entra e não muda')]
    public function testBloqueada(): void
    {
        $contas = (new ContasEmMemoria())->comConta(7, 'pessoa@firjan.com.br', true);
        $resultado = $this->entrar($contas, self::identidade('oid-7', 'pessoa@firjan.com.br'));

        self::assertSame(SituacaoDaEntrada::Recusada, $resultado->situacao);
        self::assertNull($contas->contas[7]['oid']);
        self::assertSame('Antes', $contas->contas[7]['nome']);
    }

    #[TestDox('RN-175: e-mail já ligado a outro oid não entra e não muda a conta')]
    public function testOutroOid(): void
    {
        $contas = (new ContasEmMemoria())->comConta(7, 'pessoa@firjan.com.br', false, 'oid-antigo');
        $resultado = $this->entrar($contas, self::identidade('oid-novo', 'pessoa@firjan.com.br'));

        self::assertSame(SituacaoDaEntrada::Recusada, $resultado->situacao);
        self::assertSame('oid-antigo', $contas->contas[7]['oid']);
    }

    #[TestDox('RN-174: conta de fora da Firjan não entra, sem criar nem mudar conta')]
    public function testForaDaFirjan(): void
    {
        $contas = (new ContasEmMemoria())->comConta(7, 'pessoa@exemplo.invalid');
        $resultado = $this->entrar($contas, self::identidade('oid-9', 'pessoa@exemplo.invalid'));

        self::assertSame(SituacaoDaEntrada::ForaDaFirjan, $resultado->situacao);
        self::assertCount(1, $contas->contas);
        self::assertNull($contas->contas[7]['oid']);
    }

    private function entrar(ContasEmMemoria $contas, IdentidadeMicrosoft $identidade): ResultadoDaEntrada
    {
        return (new EntrarComMicrosoft($contas, self::DIRETORIO))->executar($identidade);
    }

    private static function identidade(string $oid, string $email, string $nome = 'Pessoa Teste'): IdentidadeMicrosoft
    {
        return new IdentidadeMicrosoft($oid, self::DIRETORIO, $nome, $email);
    }
}
