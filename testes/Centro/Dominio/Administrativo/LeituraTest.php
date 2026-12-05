<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class LeituraTest extends TestCase
{
    #[TestDox('RN-107 (foco 5): valor em reais com ponto e vírgula é lido no formato brasileiro')]
    public function testDinheiro(): void
    {
        $leitura = new Leitura(['valor' => 'R$ 1.234,56', 'outro' => '920']);
        self::assertSame('1234.56', $leitura->dinheiro('valor'));
        self::assertSame('920.00', $leitura->dinheiro('outro'));
        self::assertSame('', (new Leitura(['valor' => 'mil reais']))->dinheiro('valor'));
    }

    #[TestDox('RN-108: opção que não está ativa na lista é recusada; "Outro" pede o texto')]
    public function testOpcao(): void
    {
        $opcoes = [Lista::Rubricas->value => [7]];
        $leitura = new Leitura(['rubrica' => '8', 'local' => 'outro'], $opcoes);
        $leitura->opcao('rubrica', Lista::Rubricas);
        $leitura->opcao('local', Lista::LocaisEntrega, true);
        $erros = $leitura->respostas()->erros;
        self::assertArrayHasKey('rubrica', $erros);
        self::assertArrayHasKey('local_outro', $erros);
    }

    #[TestDox('RN-111: campo sensível é marcado e, mesmo inválido, não volta pela sessão')]
    public function testSensiveis(): void
    {
        $leitura = new Leitura(['banco' => '001', 'cpf' => '123.456.789-00']);
        $leitura->texto('banco', true, 50, true);
        $leitura->cpf('cpf');
        $respostas = $leitura->respostas();
        self::assertSame(['banco'], $respostas->sensiveis);
        self::assertSame(['banco', 'cpf'], $respostas->naoVoltam);
        self::assertArrayHasKey('cpf', $respostas->erros);
    }

    #[TestDox('RN-107: campo obrigatório vazio dá erro; opcional vazio não é guardado')]
    public function testObrigatorio(): void
    {
        $leitura = new Leitura(['obs' => '  ']);
        $leitura->texto('nome');
        $leitura->texto('obs', false);
        $respostas = $leitura->respostas();
        self::assertArrayHasKey('nome', $respostas->erros);
        self::assertArrayNotHasKey('obs', $respostas->valores);
    }
}
