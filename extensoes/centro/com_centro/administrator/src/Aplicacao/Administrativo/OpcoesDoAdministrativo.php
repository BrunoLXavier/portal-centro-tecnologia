<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;

/**
 * O que o pedido administrativo aceita como escolha: os ids ativos das listas editáveis, as coordenações do cadastro
 * por unidade (RN-134, RN-140) e os centros de custo ligados (RN-135, RN-137).
 */
final readonly class OpcoesDoAdministrativo
{
    /**
     * @param array<string, list<int>> $ids os ids ativos por lista (valor de Lista)
     * @param array<int, array<int, string>> $coordenacoes nome por id da coordenação, por id da unidade
     */
    public function __construct(
        public array $ids,
        public array $coordenacoes = [],
        public CentrosDeCusto $centros = new CentrosDeCusto([]),
    ) {
    }

    /**
     * RN-134: as coordenações da unidade; com "Outra" (null), todas.
     *
     * @return array<int, string> nome por id da coordenação
     */
    public function coordenacoesDa(?int $unidadeId): array
    {
        if ($unidadeId !== null) {
            return $this->coordenacoes[$unidadeId] ?? [];
        }
        $todas = [];
        foreach ($this->coordenacoes as $daUnidade) {
            $todas += $daUnidade;
        }

        return $todas;
    }

    /**
     * RN-137: os ids aceitos por lista, com o Centro de custo restrito aos ligados à coordenação; sem nenhum, aos da
     * unidade; sem nenhum ligado, a lista inteira.
     *
     * @return array<string, list<int>>
     */
    public function idsPara(?int $unidadeId, ?int $coordenacaoId): array
    {
        $ativos = $this->ids[Lista::CentrosCusto->value] ?? [];
        $ligados = array_values(array_intersect($this->centros->de($unidadeId, $coordenacaoId), $ativos));
        if ($ligados === [] && $coordenacaoId !== null) {
            $ligados = array_values(array_intersect($this->centros->de($unidadeId), $ativos));
        }

        return $ligados === [] ? $this->ids : [Lista::CentrosCusto->value => $ligados] + $this->ids;
    }
}
