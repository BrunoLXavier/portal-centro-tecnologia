<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CargoDeGestor;
use Firjan\Component\Centro\Administrator\Dominio\Predio\CentrosDeCusto;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenacao;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\TipoDeUnidade;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;

/** Prédio fictício: duas unidades, quatro gestores e uma coordenação sem unidade (RN-141). */
final class PredioEmMemoria implements RepositorioDoPredio
{
    /**
     * @param list<int> $destaques os gestores em destaque (RN-143)
     * @param list<int> $gerentes os gestores com o cargo Gerente (RN-145)
     */
    public function __construct(private readonly array $destaques = [], private readonly array $gerentes = [])
    {
    }

    public function unidadesPublicadas(): array
    {
        return [
            new Unidade(1, 'Unidade A', TipoDeUnidade::InstitutoSenai, ''),
            new Unidade(2, 'Unidade B', TipoDeUnidade::CentroSesi, ''),
        ];
    }

    public function coordenadores(): array
    {
        return array_map(
            fn (int $id, int $unidade): Coordenador => new Coordenador(
                $unidade,
                'Pessoa ' . $id,
                'pessoa' . $id . '@exemplo.invalid',
                '100' . $id,
                id: $id,
                destaque: in_array($id, $this->destaques, true),
                cargo: in_array($id, $this->gerentes, true) ? CargoDeGestor::Gerente : CargoDeGestor::Coordenador
            ),
            [1, 2, 3, 4],
            [1, 1, 1, 2]
        );
    }

    public function coordenacoes(): array
    {
        return [
            new Coordenacao(10, 1, 'QV Exemplo', [1]),
            new Coordenacao(11, 1, 'CBT Exemplo', [1, 2]),
            new Coordenacao(12, 1, 'SUS Exemplo'),
            new Coordenacao(13, null, 'PMO Exemplo', [4]),
        ];
    }

    public function coordenacoesPorUnidade(): array
    {
        return [];
    }

    public function centrosDeCusto(): CentrosDeCusto
    {
        return new CentrosDeCusto([]);
    }

    public function centrosDeCustoLigados(string $dono, int $id): array
    {
        return [];
    }

    public function salvarCentrosDeCusto(string $dono, int $id, array $opcoes): void
    {
    }
}
