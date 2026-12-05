<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\PaginaInicial;

use Closure;
use Firjan\Component\Centro\Administrator\Dominio\PaginaInicial\BlocosDaPagina;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class BlocosDaPaginaTest extends TestCase
{
    #[TestDox('RN-149: um bloco por módulo com título, na ordem dos módulos')]
    public function testOrdemDosModulos(): void
    {
        $blocos = BlocosDaPagina::montar([
            self::modulo(7, 'Contatos', true, 'centro:predio'),
            self::modulo(3, 'Agenda', true),
            self::modulo(5, 'Pedidos', true, 'centro:participe'),
        ], self::endereco());

        self::assertSame([7, 3, 5], array_keys($blocos));
        self::assertSame(['Contatos', 'Agenda', 'Pedidos'], array_column($blocos, 'titulo'));
    }

    #[TestDox('RN-150: título do módulo, frase da Nota e âncora do título sem acento')]
    public function testTituloFraseEAncora(): void
    {
        $blocos = BlocosDaPagina::montar([
            self::modulo(1, 'Notícias', true, 'centro:destaques', 'O que está acontecendo nas equipes.'),
            self::modulo(2, 'Agenda', true),
        ], self::endereco());

        self::assertSame([
            'titulo' => 'Notícias',
            'nota' => 'O que está acontecendo nas equipes.',
            'ancora' => 'noticias',
            'classe' => 'bloco-noticias',
        ], $blocos[1]);
        self::assertSame('', $blocos[2]['nota']);
        self::assertSame('', $blocos[2]['classe']);
    }

    #[TestDox('RN-150: módulo com o título oculto não abre bloco')]
    public function testTituloOculto(): void
    {
        $blocos = BlocosDaPagina::montar([
            self::modulo(1, 'Agenda', true),
            self::modulo(2, 'Agenda da semana', false),
            self::modulo(3, 'Notícias', true, 'centro:destaques'),
            self::modulo(4, 'Notícias (lista)', false, 'centro:noticias'),
        ], self::endereco());

        self::assertSame([1, 3], array_keys($blocos));
    }

    #[TestDox('RN-150: título repetido ganha -2, -3 na âncora; título sem letras vira "bloco"')]
    public function testAncoraRepetida(): void
    {
        $blocos = BlocosDaPagina::montar([
            self::modulo(1, 'Agenda', true),
            self::modulo(2, 'Agenda', true),
            self::modulo(3, 'Agenda', true),
            self::modulo(4, '!!!', true),
        ], self::endereco());

        self::assertSame(['agenda', 'agenda-2', 'agenda-3', 'bloco'], array_column($blocos, 'ancora'));
    }

    #[TestDox('RN-126: o menu tem os blocos com título, na mesma ordem, com a âncora de cada um')]
    public function testMenu(): void
    {
        $blocos = BlocosDaPagina::montar([
            self::modulo(9, 'Unidade', true, 'centro:numeros'),
            self::modulo(4, 'Agenda da semana', false),
            self::modulo(2, 'Fale conosco', true, 'centro:predio'),
        ], self::endereco());

        self::assertSame([
            ['titulo' => 'Unidade', 'ancora' => 'unidade'],
            ['titulo' => 'Fale conosco', 'ancora' => 'fale-conosco'],
        ], BlocosDaPagina::menu($blocos));
    }

    #[TestDox('RN-126: sem módulo publicado, a página e o menu ficam sem blocos')]
    public function testSemModulos(): void
    {
        self::assertSame([], BlocosDaPagina::menu(BlocosDaPagina::montar([], self::endereco())));
    }

    /** @return array{id: int, titulo: string, mostraTitulo: bool, nota: string, leiaute: string} */
    private static function modulo(
        int $id,
        string $titulo,
        bool $mostraTitulo,
        string $leiaute = '',
        string $nota = ''
    ): array {
        return [
            'id' => $id,
            'titulo' => $titulo,
            'mostraTitulo' => $mostraTitulo,
            'nota' => $nota,
            'leiaute' => $leiaute,
        ];
    }

    /** Faz o papel do OutputFilter::stringURLSafe do Joomla, que o site usa. */
    private static function endereco(): Closure
    {
        return static function (string $titulo): string {
            $sem = strtr(mb_strtolower($titulo), ['í' => 'i', 'á' => 'a', 'ã' => 'a', 'ç' => 'c', 'é' => 'e']);

            return trim((string) preg_replace('/[^a-z0-9]+/', '-', $sem), '-');
        };
    }
}
