<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;

/** RN-157: quando o pedido chega ao fim, os valores dos documentos gerados se apagam e fica só o PDF. */
final class ApagarValoresDoPedido
{
    public function __construct(private readonly RepositorioDeGerados $gerados)
    {
    }

    public function executar(string $formulario, int $pedidoId, string $estado): void
    {
        if (FimDoPedido::chegou($formulario, $estado)) {
            $this->gerados->apagarValoresDoPedido($formulario, $pedidoId);
        }
    }
}
