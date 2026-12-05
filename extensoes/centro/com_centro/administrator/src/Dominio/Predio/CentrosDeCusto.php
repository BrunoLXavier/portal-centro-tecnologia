<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/**
 * RN-135: os centros de custo de uma unidade são os ligados a ela; os de uma coordenação, os ligados à coordenação.
 * Lista vazia quer dizer "nenhum ligado": quem pergunta cai para a unidade ou mostra a lista inteira (RN-137).
 */
final readonly class CentrosDeCusto
{
    /** @param list<LigacaoDeCentroDeCusto> $ligacoes */
    public function __construct(private array $ligacoes)
    {
    }

    /**
     * @param ?int $unidadeId null quando a pessoa escolheu "Outra" unidade
     * @param ?int $coordenacaoId null sem coordenação escolhida
     * @return list<int> os ids das opções, sem repetir, na ordem das ligações recebidas
     */
    public function de(?int $unidadeId, ?int $coordenacaoId = null): array
    {
        $ids = [];
        foreach ($this->ligacoes as $ligacao) {
            $vale = $coordenacaoId !== null
                ? $ligacao->coordenacaoId === $coordenacaoId
                : $unidadeId !== null && $ligacao->coordenacaoId === null && $ligacao->unidadeId === $unidadeId;
            if ($vale && !in_array($ligacao->opcaoId, $ids, true)) {
                $ids[] = $ligacao->opcaoId;
            }
        }

        return $ids;
    }

    /**
     * Para o navegador aplicar a mesma regra: as unidades e as coordenações ligadas a cada opção.
     *
     * @return array<int, array{unidades: list<int>, coordenacoes: list<int>}>
     */
    public function porOpcao(): array
    {
        $porOpcao = [];
        foreach ($this->ligacoes as $ligacao) {
            $da = $porOpcao[$ligacao->opcaoId] ?? ['unidades' => [], 'coordenacoes' => []];
            if ($ligacao->coordenacaoId !== null) {
                $da['coordenacoes'] = array_values(array_unique([...$da['coordenacoes'], $ligacao->coordenacaoId]));
            } elseif ($ligacao->unidadeId !== null) {
                $da['unidades'] = array_values(array_unique([...$da['unidades'], $ligacao->unidadeId]));
            }
            $porOpcao[$ligacao->opcaoId] = $da;
        }

        return $porOpcao;
    }
}
