<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\TextoDeBusca;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;

/**
 * Página Contatos e bloco Contatos da página inicial (RN-142, RN-143): as unidades do bloco de hoje (RN-141), com a
 * busca e os filtros, e os gestores em destaque na frente. A unidade e a coordenação de quem está em destaque sobem
 * para o topo; dentro da coordenação, quem está em destaque vem primeiro.
 */
final class ConsultarContatos
{
    public function __construct(private readonly ConsultarQuemEstaNoPredio $predio)
    {
    }

    /** @return list<UnidadeNaTela> */
    public function executar(bool $entrou, FiltroDeContatos $filtro): array
    {
        $unidades = [];
        foreach ($this->predio->executar($entrou) as $naTela) {
            if ($filtro->unidadeId === null || $filtro->unidadeId === $naTela->unidade->id) {
                $unidade = $this->filtrada($naTela, $filtro);
                if ($unidade->coordenadores !== [] || $unidade->coordenacoes !== []) {
                    $unidades[] = $unidade;
                }
            }
        }

        return self::comDestaqueNaFrente($unidades, static fn (UnidadeNaTela $unidade): bool => self::temDestaque(
            [...$unidade->coordenadores, ...array_merge(...array_column($unidade->coordenacoes, 'gestores'))]
        ));
    }

    private function filtrada(UnidadeNaTela $naTela, FiltroDeContatos $filtro): UnidadeNaTela
    {
        $unidade = $naTela->unidade;
        $achouAUnidade = TextoDeBusca::aparece($filtro->termo, $unidade->nome);
        $coordenacoes = [];
        foreach ($naTela->coordenacoes as $coordenacao) {
            if ($filtro->coordenacaoId !== null && $filtro->coordenacaoId !== $coordenacao['id']) {
                continue;
            }
            $achou = $achouAUnidade || TextoDeBusca::aparece($filtro->termo, $coordenacao['nome']);
            $gestores = $this->gestores($coordenacao['gestores'], $filtro, $achou);
            if ($gestores !== []) {
                $coordenacoes[] = ['gestores' => $gestores] + $coordenacao;
            }
        }
        $semCoordenacao = $filtro->coordenacaoId === null
            ? $this->gestores($naTela->coordenadores, $filtro, $achouAUnidade) : [];
        $coordenacoes = self::comDestaqueNaFrente(
            $coordenacoes,
            static fn (array $coordenacao): bool => self::temDestaque($coordenacao['gestores'])
        );

        return new UnidadeNaTela($unidade, $semCoordenacao, $coordenacoes);
    }

    /**
     * @param list<Coordenador> $gestores
     * @return list<Coordenador>
     */
    private function gestores(array $gestores, FiltroDeContatos $filtro, bool $achouOGrupo): array
    {
        $encontrados = array_values(array_filter(
            $gestores,
            static fn (Coordenador $gestor): bool => (!$filtro->soDestaque || $gestor->destaque)
                && ($achouOGrupo || TextoDeBusca::aparece($filtro->termo, $gestor->nome, $gestor->email))
        ));

        return self::comDestaqueNaFrente($encontrados, static fn (Coordenador $gestor): bool => $gestor->destaque);
    }

    /** @param list<Coordenador> $gestores */
    private static function temDestaque(array $gestores): bool
    {
        return array_filter($gestores, static fn (Coordenador $gestor): bool => $gestor->destaque) !== [];
    }

    /**
     * Os que estão em destaque na frente, sem mudar a ordem da administração entre eles nem entre os demais.
     *
     * @template T
     * @param list<T> $itens
     * @param callable(T): bool $emDestaque
     * @return list<T>
     */
    private static function comDestaqueNaFrente(array $itens, callable $emDestaque): array
    {
        $frente = array_values(array_filter($itens, $emDestaque));
        $resto = array_values(array_filter($itens, static fn ($item): bool => !$emDestaque($item)));

        return [...$frente, ...$resto];
    }
}
