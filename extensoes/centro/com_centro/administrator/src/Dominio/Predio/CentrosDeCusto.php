<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/**
 * RN-135: os centros de custo de uma unidade são os ligados a ela e aos gestores dela; os de uma coordenação, os
 * dos gestores dela. Lista vazia quer dizer "nenhum ligado": quem pergunta mostra a lista inteira (RN-137).
 */
final readonly class CentrosDeCusto
{
    /** @param list<LigacaoDeCentroDeCusto> $ligacoes */
    public function __construct(private array $ligacoes)
    {
    }

    /**
     * @param ?int $unidadeId null quando a pessoa escolheu "Outra" unidade
     * @param string $coordenacao '' sem coordenação escolhida
     * @return list<int> os ids das opções, sem repetir, na ordem das ligações recebidas
     */
    public function de(?int $unidadeId, string $coordenacao = ''): array
    {
        $ids = [];
        foreach ($this->ligacoes as $ligacao) {
            $daUnidade = $unidadeId === null || $ligacao->unidadeId === $unidadeId;
            $vale = $coordenacao !== ''
                ? $ligacao->doGestor && $ligacao->coordenacao === $coordenacao && $daUnidade
                : $unidadeId !== null && $daUnidade;
            if ($vale && !in_array($ligacao->opcaoId, $ids, true)) {
                $ids[] = $ligacao->opcaoId;
            }
        }

        return $ids;
    }

    /**
     * Para o navegador aplicar a mesma regra: as unidades e as coordenações (com a unidade do gestor, porque o nome
     * pode se repetir em outra unidade) de cada opção ligada.
     *
     * @return array<int, array{unidades: list<int>, coordenacoes: list<array{int, string}>}>
     */
    public function porOpcao(): array
    {
        $porOpcao = [];
        foreach ($this->ligacoes as $ligacao) {
            $da = $porOpcao[$ligacao->opcaoId] ?? ['unidades' => [], 'coordenacoes' => []];
            $da['unidades'] = array_values(array_unique([...$da['unidades'], $ligacao->unidadeId]));
            if ($ligacao->doGestor && $ligacao->coordenacao !== '') {
                $par = [$ligacao->unidadeId, $ligacao->coordenacao];
                $da['coordenacoes'] = in_array($par, $da['coordenacoes'], true)
                    ? $da['coordenacoes'] : [...$da['coordenacoes'], $par];
            }
            $porOpcao[$ligacao->opcaoId] = $da;
        }

        return $porOpcao;
    }
}
