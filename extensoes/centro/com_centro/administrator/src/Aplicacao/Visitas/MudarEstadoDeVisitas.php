<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\ApagarValoresDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Modelos\FimDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\MotivoObrigatorio;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\TransicaoInvalida;

/** Ações em lote da tela 9: aprovar, recusar e cancelar (RN-10, RN-11). Cada visita muda ou não por si. */
final class MudarEstadoDeVisitas
{
    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly ?ApagarValoresDoPedido $apagarValores = null,
    ) {
    }

    /** @param list<int> $ids */
    public function executar(array $ids, EstadoVisita $destino, ?int $motivoId): RelatorioDoLote
    {
        $mudaram = 0;
        $naoMudaram = [];
        foreach ($ids as $id) {
            $visita = $this->repositorio->visita($id);
            if ($visita === null) {
                $naoMudaram[$id] = 'Visita não encontrada.';
                continue;
            }
            try {
                $visita->mudarEstado($destino, $motivoId);
            } catch (TransicaoInvalida | MotivoObrigatorio $erro) {
                $naoMudaram[$id] = $erro->getMessage();
                continue;
            }
            $this->repositorio->gravarEstado($visita);
            $this->apagarValores?->executar(FimDoPedido::EVENTO, $id, $destino->value);
            $mudaram++;
        }

        return new RelatorioDoLote($mudaram, $naoMudaram);
    }
}
