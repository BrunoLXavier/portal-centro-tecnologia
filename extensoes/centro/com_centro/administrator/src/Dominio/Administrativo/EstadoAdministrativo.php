<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * Estados do pedido administrativo (RN-110). Qualquer estado pode ir para qualquer outro; "aguardando correção" e
 * "não atendido" exigem o texto que quem pediu lê.
 */
enum EstadoAdministrativo: string
{
    case Recebido = 'recebido';
    case EmAndamento = 'em_andamento';
    case AguardandoCorrecao = 'aguardando_correcao';
    case Concluido = 'concluido';
    case NaoAtendido = 'nao_atendido';

    /** RF-60: o filtro "abertos" do painel. */
    public function aberto(): bool
    {
        return $this === self::Recebido || $this === self::EmAndamento || $this === self::AguardandoCorrecao;
    }

    public function exigeTexto(): bool
    {
        return $this === self::AguardandoCorrecao || $this === self::NaoAtendido;
    }
}
