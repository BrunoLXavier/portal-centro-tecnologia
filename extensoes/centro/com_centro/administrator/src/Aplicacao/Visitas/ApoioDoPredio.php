<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\Placa;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/**
 * RN-28: o bloco "Apoio do prédio", igual na visita e no evento. A sala fica no pedido, pelo conflito. Os dados
 * contábeis são três campos (RN-137): cada um é uma opção da lista, o texto do "Outro" (RN-148) ou, com a lista
 * vazia, o texto digitado.
 */
final readonly class ApoioDoPredio
{
    /** O valor que abre o texto do "Outro" nos dados contábeis (RN-148). */
    public const OUTRO = 'outro';

    /** Cada dado contábil, a lista dele e as colunas da visita: a opção escolhida e o texto. */
    public const CONTABEIS = [
        'centro_custo' => [Lista::CentrosCusto, 'centro_custo_id', 'centro_custo_texto'],
        'item_contabil' => [Lista::ItensContabeis, 'item_contabil_id', 'item_contabil'],
        'classe_valor' => [Lista::ClassesValor, 'classe_valor_id', 'classe_valor'],
    ];

    public string $pessoas;
    public ?bool $estacionamento;
    public string $placas;
    public ?int $alimentacaoId;
    /** RN-180: a alimentação "Outro", que pede os dados contábeis como as opções com custo. */
    public bool $alimentacaoOutra;
    /** @var array<string, string> o valor de cada dado contábil, por campo */
    public array $contabeis;
    /** @var array<string, string> o texto do "Outro" de cada dado contábil, por campo */
    public array $outros;

    /** @param array<string, mixed> $campos com os nomes dos campos do formulário */
    public function __construct(array $campos)
    {
        $this->pessoas = CamposDoFormulario::texto($campos, 'pessoas');
        $this->estacionamento = CamposDoFormulario::simOuNao($campos, 'estacionamento');
        $placas = $this->estacionamento === true ? CamposDoFormulario::texto($campos, 'placas') : '';
        $this->placas = Placa::linhas($placas) ?? $placas;
        $this->alimentacaoId = CamposDoFormulario::id($campos, 'alimentacao_id');
        $this->alimentacaoOutra = CamposDoFormulario::texto($campos, 'alimentacao_id') === self::OUTRO;
        $contabeis = [];
        $outros = [];
        foreach (array_keys(self::CONTABEIS) as $campo) {
            $contabeis[$campo] = CamposDoFormulario::texto($campos, $campo);
            $outros[$campo] = CamposDoFormulario::texto($campos, $campo . '_outro');
        }
        $this->contabeis = $contabeis;
        $this->outros = $outros;
    }

    /**
     * @param ?array<string, bool> $pelaLista se cada dado contábil vem da lista (OpcoesDoPedido::contabeisPelaLista);
     *     null quando a alimentação não pede dados contábeis: eles não foram conferidos e não se gravam
     * @return array<string, mixed> com os textos do "Outro" em sugestoes_contabeis, por lista (RN-04)
     */
    public function paraColunas(?array $pelaLista): array
    {
        $colunas = [
            'pessoas' => $this->pessoas,
            'placas' => $this->placas,
            'alimentacao_id' => $this->alimentacaoId,
            'sugestoes_contabeis' => [],
        ];
        foreach (self::CONTABEIS as $campo => [$lista, $colunaDaOpcao, $colunaDoTexto]) {
            $valor = $pelaLista === null ? '' : $this->contabeis[$campo];
            $daLista = $pelaLista[$campo] ?? false;
            $outro = $daLista && $valor === self::OUTRO ? $this->outros[$campo] : null;
            $colunas[$colunaDaOpcao] = $daLista && $outro === null && $valor !== '' ? (int) $valor : null;
            $colunas[$colunaDoTexto] = $daLista ? $outro : ($valor === '' ? null : $valor);
            if ($outro !== null) {
                $colunas['sugestoes_contabeis'][$lista->value] = $outro;
            }
        }

        return $colunas;
    }
}
