<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedidoDeAcesso;

/** RN-92: o pedido novo de acesso avisa o e-mail da segurança, com todos os dados, CPF inclusive (resposta 11C). */
final class AvisarSeguranca
{
    public function __construct(
        private readonly AvisoPorEmail $email,
        private readonly EnderecosDosAvisos $enderecos,
    ) {
    }

    public function avisar(int $numero, PedidoDeAcesso $pedido): void
    {
        $para = $this->enderecos->seguranca();
        if ($para !== null) {
            $this->email->pedidoDeAcesso($numero, $pedido, $para);
        }
    }
}
