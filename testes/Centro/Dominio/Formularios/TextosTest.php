<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\ConferenciaDoTexto;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Marcadores;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoSimples;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class TextosTest extends TestCase
{
    #[TestDox('RN-122: os marcadores saem do texto sem repetir, na ordem em que aparecem')]
    public function testMarcadoresDoTexto(): void
    {
        self::assertSame(
            ['prazo_dias', 'numero'],
            Marcadores::doTexto('Faltam {prazo_dias} dias; pedido {numero}, prazo {prazo_dias}. {Errado} { x }')
        );
    }

    #[TestDox('RN-122: marcador com valor é trocado; marcador sem valor fica como está')]
    public function testTrocar(): void
    {
        self::assertSame('Pedido 12, {tipo}.', Marcadores::trocar('Pedido {numero}, {tipo}.', ['numero' => '12']));
    }

    #[TestDox('RN-122: o padrão de idioma troca %d, %s e %1$d pelos marcadores do catálogo, na ordem')]
    public function testNoPadrao(): void
    {
        self::assertSame(
            'Faltam {dias_ate_inicio} dias; o prazo é de {prazo_dias}.',
            Marcadores::noPadrao('Faltam %d dias; o prazo é de %s.', ['dias_ate_inicio', 'prazo_dias'])
        );
        self::assertSame('{b} e {a}', Marcadores::noPadrao('%2$s e %1$d', ['a', 'b']));
        self::assertSame('Sobra %s', Marcadores::noPadrao('Sobra %s', []));
    }

    #[TestDox('RN-122: marcador que o texto não aceita impede salvar')]
    public function testMarcadorDesconhecido(): void
    {
        self::assertSame(
            'Este texto não aceita {prazo_dia}.',
            ConferenciaDoTexto::erro(self::faixa(), 'Faltam {prazo_dia} dias.')
        );
        self::assertNull(ConferenciaDoTexto::erro(self::faixa(), 'Faltam {prazo_dias} dias.'));
    }

    #[TestDox('RN-122: tirar um marcador do catálogo salva, com aviso')]
    public function testTirados(): void
    {
        self::assertNull(ConferenciaDoTexto::erro(self::faixa(), 'Peça com antecedência.'));
        self::assertSame(['prazo_dias'], ConferenciaDoTexto::tirados(self::faixa(), 'Peça com antecedência.'));
        self::assertSame([], ConferenciaDoTexto::tirados(self::faixa(), 'Prazo: {prazo_dias}.'));
    }

    #[TestDox('RN-121: texto vazio não salva; volta ao padrão é pelo "Voltar ao padrão"')]
    public function testVazio(): void
    {
        self::assertSame('Escreva o texto ou use "Voltar ao padrão".', ConferenciaDoTexto::erro(self::faixa(), "  \n"));
    }

    #[TestDox('RN-121: texto curto aceita até 255 caracteres e longo até 4000')]
    public function testTamanho(): void
    {
        $curto = new TextoDoCatalogo('titulo', 'Título', null);
        self::assertNull(ConferenciaDoTexto::erro($curto, str_repeat('á', 255)));
        self::assertSame('Use até 255 caracteres.', ConferenciaDoTexto::erro($curto, str_repeat('á', 256)));
        self::assertNull(ConferenciaDoTexto::erro(self::faixa(), str_repeat('a', 4000)));
        self::assertSame('Use até 4000 caracteres.', ConferenciaDoTexto::erro(self::faixa(), str_repeat('a', 4001)));
    }

    #[TestDox('RN-124: o texto do e-mail de aviso sem {link} não salva')]
    public function testEmailSemLink(): void
    {
        $email = new TextoDoCatalogo('pedido_novo_texto', 'Texto', null, ['tipo', 'link'], true, true, 'pedido_novo');
        self::assertSame(
            'O e-mail precisa de {link}, para quem recebe chegar à ficha.',
            ConferenciaDoTexto::erro($email, 'Chegou um pedido de {tipo}.')
        );
        self::assertNull(ConferenciaDoTexto::erro($email, "Chegou um pedido de {tipo}.\n\nVeja: {link}"));
    }

    #[TestDox('RN-123: linha em branco separa parágrafos e quebra simples vira <br>')]
    public function testParagrafos(): void
    {
        self::assertSame("Um</p><p>Dois<br>\ntrês", TextoSimples::paragrafos("Um\r\n\r\nDois\ntrês\n", []));
        self::assertSame('Um</p><p class="nota">Dois', TextoSimples::paragrafos("Um\n \nDois", [], 'nota'));
    }

    #[TestDox('RN-123: endereço com http://, https:// ou www. vira link, sem a pontuação do fim')]
    public function testLinks(): void
    {
        self::assertSame(
            'Veja <a href="https://www.exemplo.invalid">www.exemplo.invalid</a>.',
            TextoSimples::paragrafos('Veja www.exemplo.invalid.', [])
        );
        self::assertSame(
            '(<a href="http://exemplo.invalid/a?b=1&amp;c=2">http://exemplo.invalid/a?b=1&amp;c=2</a>)',
            TextoSimples::paragrafos('(http://exemplo.invalid/a?b=1&c=2)', [])
        );
        self::assertSame('exemplo.invalid sem prefixo', TextoSimples::linha('exemplo.invalid sem prefixo', []));
    }

    #[TestDox('RN-123: nenhum HTML digitado passa, nem pelo valor de um marcador (RN-122)')]
    public function testEscape(): void
    {
        self::assertSame(
            '&lt;b&gt;x&lt;/b&gt; do &lt;i&gt;tipo&lt;/i&gt;',
            TextoSimples::linha('<b>x</b> do {tipo}', ['tipo' => '<i>tipo</i>'])
        );
    }

    #[TestDox('RN-123: título e assunto ficam numa linha só')]
    public function testLinha(): void
    {
        self::assertSame(
            'Pedido 7 de visita',
            TextoSimples::linha("  Pedido {numero}\n  de visita ", ['numero' => '7'])
        );
    }

    private static function faixa(): TextoDoCatalogo
    {
        return new TextoDoCatalogo('faixa_prazo', 'Faixa', 'COM_X', ['prazo_dias'], false, true);
    }
}
