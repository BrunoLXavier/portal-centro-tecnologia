<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ListaTest extends TestCase
{
    #[TestDox('RN-164: toda lista está em um assunto da coluna, e em um só; Plataformas fica de fora (RN-134)')]
    public function testUmAssuntoPorLista(): void
    {
        $naColuna = array_merge(...array_values(Lista::porAssunto()));
        $nomes = array_map(static fn (Lista $lista): string => $lista->value, $naColuna);

        self::assertSame(array_unique($nomes), $nomes, 'nenhuma lista em dois assuntos');
        $foraDaColuna = array_values(array_diff(
            array_map(static fn (Lista $lista): string => $lista->value, Lista::cases()),
            $nomes
        ));
        self::assertSame([Lista::Plataformas->value], $foraDaColuna);
    }

    #[TestDox('RN-164: os assuntos da coluna, na ordem da tela')]
    public function testAssuntos(): void
    {
        self::assertSame(['visitas', 'acesso', 'noticias', 'contabil', 'pessoas'], array_keys(Lista::porAssunto()));
    }
}
