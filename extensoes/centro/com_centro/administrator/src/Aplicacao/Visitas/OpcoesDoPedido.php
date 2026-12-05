<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;

/** O que a administração configura para os pedidos do site (tela 22, RF-02, RN-28) e os campos (RF-63). */
final readonly class OpcoesDoPedido
{
    /**
     * @param list<int> $alimentacoesComContabeis opções de Alimentação marcadas "pede dados contábeis"
     * @param list<int> $centrosDeCusto os ids ativos da lista Centros de custo (RN-137)
     */
    public function __construct(
        public GradeDeHorarios $grade,
        public array $alimentacoesComContabeis = [],
        public ?ConsultarConfiguracao $configuracao = null,
        public array $centrosDeCusto = [],
        public CentrosDeCusto $ligacoes = new CentrosDeCusto([]),
    ) {
    }

    public function pedeContabeis(?int $alimentacaoId): bool
    {
        return $alimentacaoId !== null && in_array($alimentacaoId, $this->alimentacoesComContabeis, true);
    }

    /** RN-137: com a lista Centros de custo vazia, a pessoa digita o centro de custo. */
    public function centroPelaLista(): bool
    {
        return $this->centrosDeCusto !== [];
    }

    /**
     * RN-135, RN-137: os centros aceitos para a unidade de quem pede; sem nenhum ligado, a lista inteira.
     *
     * @return list<int>
     */
    public function centrosPara(?int $unidadeId): array
    {
        $ligados = array_values(array_intersect($this->ligacoes->de($unidadeId), $this->centrosDeCusto));

        return $ligados === [] ? $this->centrosDeCusto : $ligados;
    }
}
