<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Avisos;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;

/**
 * RN-62: o pedido de visita ou de evento feito pelo site avisa a administração, com quantos pedidos disputam a
 * sala no período, solicitados ou aprovados, como no painel (RN-14).
 */
final class AvisarAdministracao
{
    public function __construct(
        private readonly AvisoPorEmail $email,
        private readonly EnderecosDosAvisos $enderecos,
        private readonly RepositorioDeVisitas $visitas,
    ) {
    }

    public function avisar(int $visitaId): void
    {
        $para = $this->enderecos->administracao();
        $visita = $para === null ? null : $this->visitas->visita($visitaId);
        if ($para === null || $visita === null) {
            return;
        }
        $outras = array_filter(
            $this->visitas->sobrepostas($visita->intervalo),
            static fn (Visita $outra): bool => $outra->id !== $visitaId
        );
        $conflitos = (new DetectorDeConflito())->conflitos($visita, $outras, EscopoDoConflito::SolicitadasEAprovadas);
        $this->email->pedidoDeVisita($visitaId, count($conflitos), $para);
    }
}
