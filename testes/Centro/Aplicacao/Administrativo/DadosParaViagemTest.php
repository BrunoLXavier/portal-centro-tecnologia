<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\DadosParaViagem;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class DadosParaViagemTest extends TestCase
{
    #[TestDox('RN-113: todos os campos são opcionais; CPF inválido e data inválida são recusados')]
    public function testValidacao(): void
    {
        self::assertSame([], DadosParaViagem::doFormulario([])->erros());
        $erros = DadosParaViagem::doFormulario(['cpf' => '123.456.789-00', 'nascimento' => '31/12/1990'])->erros();
        self::assertArrayHasKey('cpf', $erros);
        self::assertArrayHasKey('nascimento', $erros);
    }

    #[TestDox('RN-113: os dados vão e voltam do JSON guardado sem perder nada nem guardar vazios')]
    public function testJson(): void
    {
        $dados = DadosParaViagem::doFormulario(['rg' => ' 00.000.000-0 ', 'cnh' => '', 'campo_estranho' => 'x']);
        $volta = DadosParaViagem::deJson($dados->paraJson());
        self::assertSame(['rg' => '00.000.000-0'], $volta->valores);
    }
}
