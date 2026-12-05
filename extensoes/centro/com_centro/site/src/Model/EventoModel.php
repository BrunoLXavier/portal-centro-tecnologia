<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Model;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeEvento;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ResultadoDoPedido;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;

\defined('_JEXEC') or die;

/** "Pedir evento" (tela 5 do mockup dos formulários, RN-27): o formulário do evento e os blocos comuns da visita. */
final class EventoModel extends PedidoModel
{
    public const FORMULARIO = 'evento';
    public const CATALOGO = 'evento';
    public const ESTADO_FORMULARIO = 'com_centro.evento.formulario';
    public const ESTADO_ENVIADO = 'com_centro.evento.enviado';

    /**
     * A confirmação: nome, período, sala e e-mail; o mesmo para o envio descartado (RN-23).
     *
     * @return array<string, string|bool>
     */
    public function resumoDoEvento(PedidoDeEvento $pedido, ResultadoDoPedido $resultado): array
    {
        $opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
        $sala = $pedido->salaId === null ? null : $opcoes->opcao($pedido->salaId);

        return [
            'email' => $pedido->quem->email,
            'quando' => self::quando($pedido->inicioEm, $pedido->fimEm),
            'nome' => $pedido->nome,
            'sala' => $sala === null ? '' : implode(', ', array_filter([$sala->nome, $sala->complemento])),
            'conflito' => $resultado->conflitos !== [],
        ];
    }
}
