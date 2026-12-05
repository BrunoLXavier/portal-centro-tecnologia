<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\CargoDaConta;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Testes\Centro\Apoio\PredioEmMemoria;

final class CargoDaContaTest extends TestCase
{
    private CargoDaConta $cargo;

    protected function setUp(): void
    {
        $this->cargo = new CargoDaConta(new PredioEmMemoria(gerentes: [2]));
    }

    #[TestDox('RN-145: a conta com o e-mail de um gestor tem o cargo da ficha, sem diferença de maiúsculas')]
    public function testContaDeGestor(): void
    {
        $conta = $this->cargo->executar(' PESSOA2@Exemplo.invalid ', 'Analista');

        self::assertSame('Gerente', $conta->cargo);
        self::assertTrue($conta->ehGestor);
        self::assertTrue($conta->ehGerente());
    }

    #[TestDox('RN-144: a coordenação da conta do gestor é a primeira em que ele está; sem nenhuma, fica vazia')]
    public function testCoordenacaoDoGestor(): void
    {
        $conta = $this->cargo->executar('pessoa2@exemplo.invalid', null);
        self::assertSame([11, 'CBT Exemplo'], [$conta->coordenacaoId, $conta->coordenacao]);

        $semCoordenacao = $this->cargo->executar('pessoa3@exemplo.invalid', null);
        self::assertSame('Coordenador', $semCoordenacao->cargo);
        self::assertFalse($semCoordenacao->ehGerente());
        self::assertSame([null, ''], [$semCoordenacao->coordenacaoId, $semCoordenacao->coordenacao]);
    }

    #[TestDox('RN-145: quem não é gestor fica com o cargo do perfil, que não vale quando é Coordenador ou Gerente')]
    public function testContaSemFicha(): void
    {
        $analista = $this->cargo->executar('outra@exemplo.invalid', 'Analista');
        self::assertSame('Analista', $analista->cargo);
        self::assertFalse($analista->ehGestor);

        self::assertNull($this->cargo->executar('outra@exemplo.invalid', ' gerente ')->cargo);
        self::assertNull($this->cargo->executar('outra@exemplo.invalid', 'Coordenador')->cargo);
        self::assertNull($this->cargo->executar('outra@exemplo.invalid', '')->cargo);
        self::assertNull($this->cargo->executar('', 'Coordenador')->cargo, 'sem e-mail não acha gestor');
    }
}
