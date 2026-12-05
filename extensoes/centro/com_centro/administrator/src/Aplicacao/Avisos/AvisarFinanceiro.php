<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/** RN-112: pedido administrativo novo, ou corrigido, avisa a equipe do tipo, sem nome, sem dado sensível e sem anexo. */
final class AvisarFinanceiro
{
    public function __construct(
        private readonly AvisoPorEmail $email,
        private readonly EnderecosDoFinanceiro $enderecos,
    ) {
    }

    public function avisar(int $numero, TipoAdministrativo $tipo, bool $corrigido): void
    {
        $para = $this->enderecos->para($tipo);
        if ($para !== null) {
            $this->email->pedidoAdministrativo($numero, $tipo, $corrigido, $para);
        }
    }
}
