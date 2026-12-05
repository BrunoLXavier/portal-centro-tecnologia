<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Placa;

/**
 * RN-28: o bloco "Apoio do prédio", igual na visita e no evento. A sala fica no pedido, pelo conflito. Os dados
 * contábeis são três campos (RN-137); o Centro de custo é uma opção da lista ou, com a lista vazia, o texto digitado.
 */
final readonly class ApoioDoPredio
{
    public string $pessoas;
    public ?bool $estacionamento;
    public string $placas;
    public ?int $alimentacaoId;
    public string $centroCusto;
    public string $itemContabil;
    public string $classeValor;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->pessoas = CamposDoFormulario::texto($campos, 'pessoas');
        $this->estacionamento = CamposDoFormulario::simOuNao($campos, 'estacionamento');
        $placas = $this->estacionamento === true ? CamposDoFormulario::texto($campos, 'placas') : '';
        $this->placas = Placa::linhas($placas) ?? $placas;
        $this->alimentacaoId = CamposDoFormulario::id($campos, 'alimentacao_id');
        $this->centroCusto = CamposDoFormulario::texto($campos, 'centro_custo');
        $this->itemContabil = CamposDoFormulario::texto($campos, 'item_contabil');
        $this->classeValor = CamposDoFormulario::texto($campos, 'classe_valor');
    }

    /**
     * @param ?bool $centroPelaLista o Centro de custo é o id de uma opção (true) ou o texto digitado (false); null
     *     quando a alimentação não pede dados contábeis: eles não foram conferidos e não se gravam
     * @return array<string, mixed>
     */
    public function paraColunas(?bool $centroPelaLista): array
    {
        $centro = $this->centroCusto === '' || $centroPelaLista === null ? null : $this->centroCusto;

        return [
            'pessoas' => $this->pessoas,
            'placas' => $this->placas,
            'alimentacao_id' => $this->alimentacaoId,
            'centro_custo_id' => $centroPelaLista && $centro !== null ? (int) $centro : null,
            'centro_custo_texto' => $centroPelaLista === false ? $centro : null,
            'item_contabil' => $centroPelaLista === null ? '' : $this->itemContabil,
            'classe_valor' => $centroPelaLista === null ? '' : $this->classeValor,
        ];
    }
}
