<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenacao;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;

/** Porta das unidades e dos gestores (RN-42), com as coordenações e os centros de custo (RN-135, RN-140). */
interface RepositorioDoPredio
{
    /** Dono de centros de custo: a unidade ou a coordenação (RN-135). */
    public const UNIDADE = 'unidade';
    public const COORDENACAO = 'coordenacao';

    /** @return list<Unidade> só as publicadas, na ordem da administração */
    public function unidadesPublicadas(): array;

    /** @return list<Coordenador> de todas as unidades, na ordem da administração */
    public function coordenadores(): array;

    /** @return list<Coordenacao> todas, com os gestores, na ordem da administração (RN-140) */
    public function coordenacoes(): array;

    /** @return array<int, array<int, string>> nome por id da coordenação, por id da unidade; só as que têm unidade */
    public function coordenacoesPorUnidade(): array;

    /** As ligações dos centros de custo ativos da lista Centros de custo. */
    public function centrosDeCusto(): CentrosDeCusto;

    /**
     * @param self::UNIDADE|self::COORDENACAO $dono
     * @return list<int> os ids das opções ligadas à unidade ou à coordenação
     */
    public function centrosDeCustoLigados(string $dono, int $id): array;

    /**
     * Troca as ligações da unidade ou da coordenação pelas escolhidas.
     *
     * @param self::UNIDADE|self::COORDENACAO $dono
     * @param list<int> $opcoes
     */
    public function salvarCentrosDeCusto(string $dono, int $id, array $opcoes): void;
}
