<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;

/** RN-61: o pedido novo de manutenção avisa o e-mail do tipo de serviço. */
final class AvisarManutencao
{
    public function __construct(
        private readonly AvisoPorEmail $email,
        private readonly EnderecosDosAvisos $enderecos,
    ) {
    }

    public function avisar(int $numero, TipoDeServico $tipo): void
    {
        $para = $this->enderecos->manutencao($tipo);
        if ($para !== null) {
            $this->email->pedidoDeManutencao($numero, $para);
        }
    }
}
