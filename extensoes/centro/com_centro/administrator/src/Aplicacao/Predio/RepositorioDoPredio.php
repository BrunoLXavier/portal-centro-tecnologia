<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;

/** Porta das unidades e dos coordenadores (RN-42), com as coordenações e os centros de custo (RN-134, RN-135). */
interface RepositorioDoPredio
{
    /** Dono de centros de custo: a unidade ou o gestor (RF-68). */
    public const UNIDADE = 'unidade';
    public const GESTOR = 'gestor';

    /** @return list<Unidade> só as publicadas, na ordem da administração */
    public function unidadesPublicadas(): array;

    /** @return list<Coordenador> de todas as unidades, na ordem da administração */
    public function coordenadores(): array;

    /** @return array<int, list<string>> as coordenações dos gestores, sem repetir, por id da unidade */
    public function coordenacoesPorUnidade(): array;

    /** As ligações dos centros de custo ativos da lista Centros de custo. */
    public function centrosDeCusto(): CentrosDeCusto;

    /**
     * @param self::UNIDADE|self::GESTOR $dono
     * @return list<int> os ids das opções ligadas à unidade ou ao gestor
     */
    public function centrosDeCustoLigados(string $dono, int $id): array;

    /**
     * Troca as ligações da unidade ou do gestor pelas escolhidas.
     *
     * @param self::UNIDADE|self::GESTOR $dono
     * @param list<int> $opcoes
     */
    public function salvarCentrosDeCusto(string $dono, int $id, array $opcoes): void;
}
