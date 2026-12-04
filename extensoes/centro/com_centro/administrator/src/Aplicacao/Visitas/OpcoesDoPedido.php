<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;

/** O que a administração configura para os pedidos do site (tela 22, RF-02). */
final readonly class OpcoesDoPedido
{
    public function __construct(public GradeDeHorarios $grade, public ?int $tipoSolicitacaoPadrao)
    {
    }
}
