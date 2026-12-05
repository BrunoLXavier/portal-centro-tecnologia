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
     * @param list<int> $itensContabeis os ids ativos da lista Itens contábeis (RN-148)
     * @param list<int> $classesValor os ids ativos da lista Classes de valor (RN-148)
     */
    public function __construct(
        public GradeDeHorarios $grade,
        public array $alimentacoesComContabeis = [],
        public ?ConsultarConfiguracao $configuracao = null,
        public array $centrosDeCusto = [],
        public CentrosDeCusto $ligacoes = new CentrosDeCusto([]),
        public array $itensContabeis = [],
        public array $classesValor = [],
    ) {
    }

    public function pedeContabeis(?int $alimentacaoId): bool
    {
        return $alimentacaoId !== null && in_array($alimentacaoId, $this->alimentacoesComContabeis, true);
    }

    /**
     * RN-137, RN-148: cada dado contábil vem da lista quando ela tem opções; com a lista vazia, a pessoa digita.
     *
     * @return array<string, bool> por campo de ApoioDoPredio::CONTABEIS
     */
    public function contabeisPelaLista(): array
    {
        return [
            'centro_custo' => $this->centrosDeCusto !== [],
            'item_contabil' => $this->itensContabeis !== [],
            'classe_valor' => $this->classesValor !== [],
        ];
    }

    /**
     * As opções aceitas em cada dado contábil; o centro de custo, pela unidade de quem pede (RN-135).
     *
     * @return list<int>
     */
    public function contabeisAceitos(string $campo, ?int $unidadeId): array
    {
        return match ($campo) {
            'centro_custo' => $this->centrosPara($unidadeId),
            'item_contabil' => $this->itensContabeis,
            default => $this->classesValor,
        };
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
