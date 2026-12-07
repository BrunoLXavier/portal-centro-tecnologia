<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Contas;

use Firjan\Component\Centro\Administrator\Aplicacao\Contas\PedidoDeEntrada;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

final class PedidoDeEntradaTest extends TestCase
{
    #[TestDox('RF-77: cada ida à Microsoft tem state, nonce e verificador próprios, que voltam iguais da sessão')]
    public function testSessao(): void
    {
        $pedido = PedidoDeEntrada::novo();
        self::assertNotEquals(PedidoDeEntrada::novo()->estado, $pedido->estado);
        self::assertNotSame($pedido->estado, $pedido->nonce);
        self::assertEquals($pedido, PedidoDeEntrada::daSessao($pedido->paraSessao()));
        self::assertNull(PedidoDeEntrada::daSessao([]));
        self::assertNull(PedidoDeEntrada::daSessao(['estado' => '', 'nonce' => 'n', 'verificador' => 'v']));
    }

    #[TestDox('RF-77: o state que volta precisa ser o guardado; vazio ou outro, recusa')]
    public function testConfere(): void
    {
        $pedido = PedidoDeEntrada::novo();
        self::assertTrue($pedido->confere($pedido->estado));
        self::assertFalse($pedido->confere(''));
        self::assertFalse($pedido->confere(PedidoDeEntrada::novo()->estado));
    }

    #[TestDox('RF-77: o desafio do PKCE é o S256 do verificador, em base64url sem preenchimento')]
    public function testDesafio(): void
    {
        $pedido = PedidoDeEntrada::daSessao(['estado' => 'e', 'nonce' => 'n',
            'verificador' => 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk']);
        self::assertNotNull($pedido);
        self::assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', $pedido->desafio());
    }
}
