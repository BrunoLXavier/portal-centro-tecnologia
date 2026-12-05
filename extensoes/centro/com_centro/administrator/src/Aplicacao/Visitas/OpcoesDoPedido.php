<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;

/** O que a administração configura para os pedidos do site (tela 22, RF-02, RN-28) e os campos (RF-63). */
final readonly class OpcoesDoPedido
{
    /** @param list<int> $alimentacoesComContabeis opções de Alimentação marcadas "pede dados contábeis" */
    public function __construct(
        public GradeDeHorarios $grade,
        public array $alimentacoesComContabeis = [],
        public ?ConsultarConfiguracao $configuracao = null,
    ) {
    }

    public function pedeContabeis(?int $alimentacaoId): bool
    {
        return $alimentacaoId !== null && in_array($alimentacaoId, $this->alimentacoesComContabeis, true);
    }
}
