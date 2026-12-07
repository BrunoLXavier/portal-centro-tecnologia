<?php

declare(strict_types=1);

namespace Testes\Centro\Dominio\Contas;

use Firjan\Component\Centro\Administrator\Dominio\Contas\ContaDaFirjan;
use Firjan\Component\Centro\Administrator\Dominio\Contas\IdentidadeMicrosoft;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class ContaDaFirjanTest extends TestCase
{
    private const DIRETORIO = 'd0000000-0000-0000-0000-000000000001';

    #[TestDox('RN-176: e-mail @firjan.com.br é da Firjan, sem diferenciar maiúsculas; outros domínios não')]
    public function testEmail(): void
    {
        self::assertTrue(ContaDaFirjan::eEmailDaFirjan('Pessoa.Teste@FIRJAN.com.br '));
        self::assertFalse(ContaDaFirjan::eEmailDaFirjan('pessoa@exemplo.invalid'));
        self::assertFalse(ContaDaFirjan::eEmailDaFirjan('pessoa@outrafirjan.com.br'));
        self::assertFalse(ContaDaFirjan::eEmailDaFirjan('a@b@firjan.com.br'));
    }

    #[TestDox('RN-174: entra só a conta do diretório da Firjan com e-mail @firjan.com.br e oid')]
    public function testIdentidade(): void
    {
        $daFirjan = new IdentidadeMicrosoft('oid-1', strtoupper(self::DIRETORIO), 'Pessoa', 'p@firjan.com.br');
        self::assertTrue(ContaDaFirjan::eDaFirjan($daFirjan, self::DIRETORIO));

        $convidado = new IdentidadeMicrosoft('oid-2', self::DIRETORIO, 'Convidado', 'c@exemplo.invalid');
        self::assertFalse(ContaDaFirjan::eDaFirjan($convidado, self::DIRETORIO));

        $outroDiretorio = new IdentidadeMicrosoft('oid-3', 'outro', 'Pessoa', 'p@firjan.com.br');
        self::assertFalse(ContaDaFirjan::eDaFirjan($outroDiretorio, self::DIRETORIO));

        $semOid = new IdentidadeMicrosoft('', self::DIRETORIO, 'Pessoa', 'p@firjan.com.br');
        self::assertFalse(ContaDaFirjan::eDaFirjan($semOid, self::DIRETORIO));
    }
}
