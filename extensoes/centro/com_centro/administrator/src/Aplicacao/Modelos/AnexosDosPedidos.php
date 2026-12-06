<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;

/** RN-158: a versão corrigida entra no pedido como os anexos dele, sem apagar a anterior. */
interface AnexosDosPedidos
{
    /** @param string $campo o campo do modelo ("bloco.campo") */
    public function anexar(string $formulario, int $pedidoId, string $campo, DocumentoDoEnvio $documento): void;
}
