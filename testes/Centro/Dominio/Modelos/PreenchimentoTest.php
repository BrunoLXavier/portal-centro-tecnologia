<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Modelos;

use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Marcador;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\ModeloDeDocumento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\Preenchimento;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\TipoDeMarcador;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PreenchimentoTest extends TestCase
{
    #[TestDox('RN-156: obrigatório vazio e valor fora do tipo dão erro; opcional vazio passa')]
    public function testErros(): void
    {
        $erros = (new Preenchimento(self::modelo(), [
            'nome' => '  ',
            'data' => '31/02/2026',
            'cpf' => '111.111.111-12',
            'email' => 'sem-arroba',
            'outro' => 'descartado',
        ]))->erros();
        self::assertSame(['nome', 'data', 'cpf', 'email'], array_keys($erros));
        self::assertSame('Preencha este campo.', $erros['nome']);
    }

    #[TestDox('RN-154: data, reais e CPF saem no formato do documento; o texto, como digitado')]
    public function testFormatoDoDocumento(): void
    {
        $documento = (new Preenchimento(self::modelo(), [
            'nome' => ' Pessoa de Exemplo ',
            'data' => '2026-12-31',
            'valor' => '1234,5',
            'cpf' => '12345678909',
            'email' => '',
        ]))->paraODocumento();
        self::assertSame('Pessoa de Exemplo', $documento['nome']);
        self::assertSame('31/12/2026', $documento['data']);
        self::assertSame('R$ 1.234,50', $documento['valor']);
        self::assertSame('123.456.789-09', $documento['cpf']);
        self::assertSame('', $documento['email']);
        self::assertArrayNotHasKey('outro', $documento);
    }

    #[TestDox('RN-157: os valores sensíveis ficam separados dos comuns')]
    public function testSeparados(): void
    {
        [$comuns, $sensiveis] = (new Preenchimento(self::modelo(), ['cpf' => '12345678909']))->separados();
        self::assertSame(['cpf' => '12345678909'], $sensiveis);
        self::assertSame(['nome', 'data', 'valor', 'email'], array_keys($comuns));
    }

    #[TestDox('RN-153: tamanho máximo do texto e número com vírgula')]
    public function testTipos(): void
    {
        self::assertNull(TipoDeMarcador::Texto->conferir(str_repeat('a', 255)));
        self::assertNotNull(TipoDeMarcador::Texto->conferir(str_repeat('a', 256)));
        self::assertNull(TipoDeMarcador::TextoLongo->conferir(str_repeat('a', 4000)));
        self::assertNull(TipoDeMarcador::Numero->conferir('1.234,5'));
        self::assertNotNull(TipoDeMarcador::Numero->conferir('doze'));
        self::assertSame('31/12/2026', TipoDeMarcador::Data->formatar('31/12/2026'));
    }

    #[TestDox('RF-74: o valor de exemplo de cada tipo passa na própria conferência')]
    public function testExemplos(): void
    {
        foreach (TipoDeMarcador::cases() as $tipo) {
            self::assertNull($tipo->conferir($tipo->exemplo()), $tipo->value);
        }
    }

    #[TestDox('RN-157: os estados de fim de cada formulário apagam os valores; os outros não')]
    public function testFimDoPedido(): void
    {
        self::assertTrue(FimDoPedido::chegou(FimDoPedido::ADMINISTRATIVO, 'concluido'));
        self::assertTrue(FimDoPedido::chegou(FimDoPedido::ACESSO, 'nao_atendido'));
        self::assertTrue(FimDoPedido::chegou(FimDoPedido::EVENTO, 'cancelada'));
        self::assertFalse(FimDoPedido::chegou(FimDoPedido::ADMINISTRATIVO, 'em_analise'));
        self::assertFalse(FimDoPedido::chegou('outro', 'concluido'));
        self::assertSame([], FimDoPedido::estados('outro'));
    }

    private static function modelo(): ModeloDeDocumento
    {
        return new ModeloDeDocumento(1, 'Ficha', 'administrativo', 'bloco.campo', 'w.docx', false, true, [
            new Marcador('nome', 'Nome', 'Ajuda.', TipoDeMarcador::Texto, true),
            new Marcador('data', 'Data', 'Ajuda.', TipoDeMarcador::Data),
            new Marcador('valor', 'Valor', 'Ajuda.', TipoDeMarcador::Reais),
            new Marcador('cpf', 'CPF', 'Ajuda.', TipoDeMarcador::Cpf, false, true),
            new Marcador('email', 'E-mail', 'Ajuda.', TipoDeMarcador::Email),
        ]);
    }
}
