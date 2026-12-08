<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Listas;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\OutrosDoEnvio;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class OutrosDoEnvioTest extends TestCase
{
    private const LISTAS = ['cargo' => Lista::Cargos, 'laboratorios' => Lista::Laboratorios];

    #[TestDox('RN-179: lê o "Outro" na lista de uma escolha e entre os IDs da lista de várias, com o texto do campo')]
    public function testLe(): void
    {
        $outros = OutrosDoEnvio::ler([
            'cargo' => 'outro',
            'cargo_outro' => 'Bolsista',
            'laboratorios' => ['3', 'outro'],
            'laboratorios_outro' => "Robótica\nSolda",
        ], self::LISTAS);

        self::assertTrue($outros->escolheu('cargo'));
        self::assertSame('Bolsista', $outros->texto('cargo'));
        self::assertSame('Robótica, Solda', $outros->texto('laboratorios'));
        self::assertCount(2, $outros->respostas());
    }

    #[TestDox('RN-179: sem "Outro" escolhido, o texto que sobrou no campo é ignorado')]
    public function testSemOutro(): void
    {
        $outros = OutrosDoEnvio::ler(['cargo' => '7', 'cargo_outro' => 'Sobra', 'laboratorios' => ['3']], self::LISTAS);

        self::assertFalse($outros->escolheu('cargo'));
        self::assertSame('', $outros->texto('cargo'));
        self::assertSame([], $outros->respostas());
    }

    #[TestDox('RN-179: "Outro" sem texto ou com item longo dá erro no campo do texto')]
    public function testConferir(): void
    {
        $erros = [];
        OutrosDoEnvio::ler([
            'cargo' => 'outro',
            'cargo_outro' => ' ',
            'laboratorios' => ['outro'],
            'laboratorios_outro' => str_repeat('a', 151),
        ], self::LISTAS)->conferir($erros);

        self::assertSame(
            ['cargo_outro' => OutrosDoEnvio::ERRO, 'laboratorios_outro' => OutrosDoEnvio::ERRO],
            $erros
        );
    }
}
