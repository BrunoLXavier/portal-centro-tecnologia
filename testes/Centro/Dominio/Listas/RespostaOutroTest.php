<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class RespostaOutroTest extends TestCase
{
    #[TestDox('RN-179: em lista de várias, um item por linha, sem vazios nem repetidos e com os espaços limpos')]
    public function testUmItemPorLinha(): void
    {
        $texto = "Robótica\n\n  Solda   fria \nRobótica";
        $resposta = RespostaOutro::doTexto(Lista::Laboratorios, 'laboratorios', $texto, true);

        self::assertSame(['Robótica', 'Solda fria'], $resposta->itens);
        self::assertSame('Robótica, Solda fria', $resposta->texto());
    }

    #[TestDox('RN-179: em lista de uma escolha, o texto inteiro é um item só, mesmo com quebra de linha')]
    public function testUmaEscolha(): void
    {
        $resposta = RespostaOutro::doTexto(Lista::Cargos, 'cargo', "Analista\nsênior", false);

        self::assertSame(['Analista sênior'], $resposta->itens);
    }

    #[TestDox('RN-179: "Outro" sem texto fica vazio, e item acima de 150 caracteres não cabe numa sugestão')]
    public function testVaziaENaoCabe(): void
    {
        self::assertTrue(RespostaOutro::doTexto(Lista::Cargos, 'cargo', "  \n ", true)->vazia());
        self::assertTrue(RespostaOutro::doTexto(Lista::Cargos, 'cargo', str_repeat('a', 150), false)->cabe());
        self::assertFalse(RespostaOutro::doTexto(Lista::Cargos, 'cargo', str_repeat('a', 151), false)->cabe());
    }
}
