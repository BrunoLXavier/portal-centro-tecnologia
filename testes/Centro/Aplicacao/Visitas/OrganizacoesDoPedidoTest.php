<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\OrganizacoesDoPedido;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class OrganizacoesDoPedidoTest extends TestCase
{
    #[TestDox('RN-201: cada linha é uma opção ou um nome digitado; linha vazia é descartada')]
    public function testLinhas(): void
    {
        $organizacoes = OrganizacoesDoPedido::doFormulario([
            ['organizacao' => '11', 'texto' => 'ignorado', 'procedencia' => 'nacional'],
            ['organizacao' => '', 'texto' => '', 'procedencia' => ''],
            ['organizacao' => 'outro', 'texto' => ' Empresa Exemplo ', 'procedencia' => 'internacional'],
            ['organizacao' => '11', 'procedencia' => 'nacional'],
        ]);

        self::assertCount(3, $organizacoes->linhas);
        self::assertSame([11], $organizacoes->ids());
        self::assertSame(['Empresa Exemplo'], $organizacoes->textos());
        self::assertFalse($organizacoes->temOutraSemNome());
        self::assertFalse($organizacoes->procedenciaFaltando());
    }

    #[TestDox('RN-201: "Outra" sem o nome e linha sem "De onde vem?" são apontadas')]
    public function testFaltas(): void
    {
        $organizacoes = OrganizacoesDoPedido::doFormulario([
            ['organizacao' => 'outro', 'texto' => '', 'procedencia' => 'nacional'],
            ['organizacao' => '12', 'procedencia' => ''],
        ]);

        self::assertTrue($organizacoes->temOutraSemNome());
        self::assertTrue($organizacoes->procedenciaFaltando());
    }

    #[TestDox('RN-201: a visita é internacional se alguma organização for, e nacional se todas forem')]
    public function testProcedenciaDaVisita(): void
    {
        $linha = static fn (string $procedencia): array => ['organizacao' => '11', 'procedencia' => $procedencia];

        self::assertSame(
            'internacional',
            OrganizacoesDoPedido::doFormulario([$linha('nacional'), $linha('internacional')])->procedencia()
        );
        self::assertSame(
            'nacional',
            OrganizacoesDoPedido::doFormulario([$linha('nacional'), $linha('nacional')])->procedencia()
        );
        self::assertSame('', OrganizacoesDoPedido::doFormulario([])->procedencia());
    }

    #[TestDox('RN-201: nas listas de antes, cada organização herda a procedência da visita')]
    public function testDasListas(): void
    {
        $organizacoes = OrganizacoesDoPedido::dasListas([11, 12], ['Empresa Exemplo'], 'internacional');

        $procedencias = array_values(array_unique(array_column($organizacoes->linhas, 'procedencia')));
        self::assertSame(['internacional'], $procedencias);
        self::assertCount(3, $organizacoes->linhas);
        self::assertFalse($organizacoes->emLinhas);
    }
}
