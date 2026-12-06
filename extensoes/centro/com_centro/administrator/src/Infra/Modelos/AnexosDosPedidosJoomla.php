<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\AnexosDosPedidos;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DocumentoDoEnvio;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Infra\Acesso\ArquivosEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\AnexosDoAdministrativoEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\RepositorioDeAdministrativosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\AnexosEmDisco;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * RN-158: a versão corrigida vai para a guarda dos anexos de cada formulário. No administrativo, numa rodada nova,
 * para a ficha a mostrar como chegada depois do envio; no acesso e no evento, como mais um documento.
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
                $this->rodadaNova($pedidoId),
                $documento
            ),
            FimDoPedido::ACESSO => (new ArquivosEmDisco($this->banco))->guardar($pedidoId, $documento),
            FimDoPedido::EVENTO => (new AnexosEmDisco($this->banco))->guardar($pedidoId, $documento),
            default => null,
        };
    }

    private function rodadaNova(int $pedidoId): int
    {
        return (int) $this->banco->setQuery(
            $this->banco->getQuery(true)->select('COALESCE(MAX(rodada), 0) + 1')
                ->from($this->banco->quoteName(RepositorioDeAdministrativosJoomla::ANEXOS))
                ->where('administrativo_id = :id')->bind(':id', $pedidoId, ParameterType::INTEGER)
        )->loadResult();
    }
}
