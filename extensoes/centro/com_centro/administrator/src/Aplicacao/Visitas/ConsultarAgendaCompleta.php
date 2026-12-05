<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\PedacoDoDia;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/**
 * Agenda completa (RN-94), sem login: os mesmos pedidos da agenda da página inicial, aprovados e realizados, na
 * forma pública (RN-18), um item por dia que o pedido toca no período, com os filtros aplicados.
 */
final class ConsultarAgendaCompleta
{
    public function __construct(
        private readonly RepositorioDeVisitas $repositorio,
        private readonly Relogio $relogio,
    ) {
    }

    /** @return list<ItemDaAgenda> em ordem de dia e de início */
    public function executar(FiltroDaAgenda $filtro): array
    {
        $periodo = $filtro->periodo();
        // As visitas guardam o relógio de parede do prédio, sem fuso; a comparação também (seção 15 do AGENTS.md).
        $agora = new DateTimeImmutable($this->relogio->agora()->format('Y-m-d H:i:s'));
        $visitas = $this->repositorio->publicasEntre($periodo->primeiroDia, $periodo->ultimoDia);
        $publicas = $visitas === [] ? [] : $this->repositorio->publicas(array_map(
            static fn (Visita $visita): int => (int) $visita->id,
            $visitas
        ));
        $itens = [];
        foreach ($visitas as $visita) {
            $publica = $publicas[(int) $visita->id] ?? null;
            if ($publica === null || !$filtro->aceita($publica)) {
                continue;
            }
            $terminou = $visita->estado() === EstadoVisita::Realizada || $visita->intervalo->fim <= $agora;
            foreach (PedacoDoDia::doIntervalo($visita->intervalo, $periodo) as $pedaco) {
                $itens[] = new ItemDaAgenda($publica, $terminou, null, $pedaco);
            }
        }
        usort($itens, static fn (ItemDaAgenda $a, ItemDaAgenda $b): int => $a->pedaco?->inicio <=> $b->pedaco?->inicio);

        return $itens;
    }
}
