<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Manutencao;

/**
 * Estados do pedido de manutenção (RN-60, ADR 0006). Qualquer estado pode ir para qualquer outro, para corrigir
 * engano; "não atendido" exige um motivo, que quem pediu lê.
 */
enum EstadoManutencao: string
{
    case Recebido = 'recebido';
    case EmAndamento = 'em_andamento';
    case Concluido = 'concluido';
    case NaoAtendido = 'nao_atendido';

    /** RF-14: o filtro "abertos" do painel. */
    public function aberto(): bool
    {
        return $this === self::Recebido || $this === self::EmAndamento;
    }

    public function exigeMotivo(): bool
    {
        return $this === self::NaoAtendido;
    }
}
