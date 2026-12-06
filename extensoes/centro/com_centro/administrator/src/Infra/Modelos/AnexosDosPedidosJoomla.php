<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\AnexosDosPedidos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Infra\Acesso\ArquivosEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\AnexosDoAdministrativoEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Visitas\AnexosEmDisco;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * RN-158: a versão corrigida vai para a guarda dos anexos de cada formulário, como mais um documento do campo. No
 * administrativo, na rodada 0: as rodadas são as do "Enviar o que falta", e a versão já vem no nome do arquivo.
 */
final class AnexosDosPedidosJoomla implements AnexosDosPedidos
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function anexar(string $formulario, int $pedidoId, string $campo, DocumentoDoEnvio $documento): void
    {
        match ($formulario) {
            FimDoPedido::ADMINISTRATIVO => (new AnexosDoAdministrativoEmDisco($this->banco))->guardar(
                $pedidoId,
                substr($campo, strpos($campo, '.') + 1),
                0,
                $documento
            ),
            FimDoPedido::ACESSO => (new ArquivosEmDisco($this->banco))->guardar($pedidoId, $documento),
            FimDoPedido::EVENTO => (new AnexosEmDisco($this->banco))->guardar($pedidoId, $documento),
            default => null,
        };
    }
}
