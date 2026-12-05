<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Acesso;

/**
 * Estados do pedido de acesso (RN-91), os mesmos da manutenção (RN-60) com o fim chamado "acesso liberado". Qualquer
 * estado pode ir para qualquer outro; "não atendido" exige um motivo, que quem pediu lê.
 */
enum EstadoAcesso: string
{
    case Recebido = 'recebido';
    case EmAndamento = 'em_andamento';
    case Liberado = 'liberado';
    case NaoAtendido = 'nao_atendido';

    /** RF-55: o filtro "abertos" do painel. */
    public function aberto(): bool
    {
        return $this === self::Recebido || $this === self::EmAndamento;
    }

    public function exigeMotivo(): bool
    {
        return $this === self::NaoAtendido;
    }

    /** RN-93: o prazo para apagar os dados sensíveis conta a partir destes estados. */
    public function encerrado(): bool
    {
        return !$this->aberto();
    }
}
