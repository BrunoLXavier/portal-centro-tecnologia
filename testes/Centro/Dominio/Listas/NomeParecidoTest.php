<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\NomeParecido;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class NomeParecidoTest extends TestCase
{
    #[TestDox('RN-04: o nome perde acento, maiúsculas, pontuação e as terminações S.A., S/A, Ltda. e ME')]
    public function testNormalizado(): void
    {
        self::assertSame('acao exemplo', NomeParecido::normalizado('  Ação Exemplo Ltda. '));
        self::assertSame('industria exemplo', NomeParecido::normalizado('Indústria Exemplo S/A'));
        self::assertSame('industria exemplo', NomeParecido::normalizado('INDUSTRIA EXEMPLO S.A.'));
        self::assertSame('loja exemplo', NomeParecido::normalizado('Loja Exemplo ME'));
        self::assertSame('mercado', NomeParecido::normalizado('Mercado'), 'só a terminação solta sai');
    }

    #[TestDox('RN-04: parecidos com até dois caracteres de diferença ou um nome contido no outro')]
    public function testParecidos(): void
    {
        self::assertTrue(NomeParecido::entre('Empresa Exemplo Ltda.', 'empresa exemplo'));
        self::assertTrue(NomeParecido::entre('Empresa Exemplu', 'Empresa Exemplo'));
        self::assertTrue(NomeParecido::entre('Instituto Exemplo', 'Exemplo'));
        self::assertFalse(NomeParecido::entre('Empresa Exemplo', 'Companhia Modelo'));
    }

    #[TestDox('RN-04: nome curto contido no outro e nome vazio não contam como parecidos')]
    public function testCurtoOuVazio(): void
    {
        self::assertFalse(NomeParecido::entre('Rio', 'Universidade do Rio Exemplo'));
        self::assertFalse(NomeParecido::entre('', 'Empresa Exemplo'));
        self::assertFalse(NomeParecido::entre('Ltda.', 'Ltda.'));
    }
}
