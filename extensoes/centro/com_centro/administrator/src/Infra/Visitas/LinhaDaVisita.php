<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DadosDaVisita;

\defined('_JEXEC') or die;

/** As colunas de #__centro_visitas que o formulário grava; origem, conta e instantes do registro ficam de fora. */
final class LinhaDaVisita
{
    public static function de(DadosDaVisita $dados): object
    {
        $linha = (object) self::colunas($dados);
        // A ciência é registrada uma vez, no envio pelo site (RN-48); o painel não a apaga ao editar.
        if ($dados->detalhes->cienteEm === null) {
            unset($linha->ciente_em);
        }
        // Sem "Outra", o painel não apaga o nome que visitas antigas guardam (chamado 59).
        if ($dados->unidadeNome === null) {
            unset($linha->unidade_nome);
        }

        return $linha;
    }

    /** @return array<string, mixed> */
    private static function colunas(DadosDaVisita $dados): array
    {
        return [
            'natureza' => $dados->natureza->value,
            'inicio_em' => $dados->inicioEm,
            'fim_em' => $dados->fimEm,
            'estado' => $dados->estado->value,
            'sala_id' => $dados->salaId,
            'objetivo_id' => $dados->objetivoId,
            'objetivo_texto' => $dados->objetivoTexto,
            'tipo_solicitacao_id' => $dados->tipoSolicitacaoId,
            'unidade_id' => $dados->unidadeId,
            'unidade_nome' => $dados->unidadeNome,
            'motivo_id' => $dados->estado->exigeMotivo() ? $dados->motivoId : null,
            'demandante' => $dados->demandante,
            'cargo_id' => $dados->cargoId,
            'email' => $dados->email,
            'telefone' => $dados->telefone,
            'observacoes' => $dados->observacoes === '' ? null : $dados->observacoes,
            'procedencia' => $dados->detalhes->procedencia,
            'area_interesse_id' => $dados->detalhes->areaInteresseId,
            'projeto' => $dados->detalhes->projeto,
            'iniciativa' => $dados->detalhes->iniciativa,
            'pessoas' => $dados->detalhes->pessoas,
            'placas' => $dados->detalhes->placas,
            'alimentacao_id' => $dados->detalhes->alimentacaoId,
            'dados_contabeis' => $dados->detalhes->dadosContabeis,
            'centro_custo_id' => $dados->detalhes->centroCustoId,
            'centro_custo_texto' => $dados->detalhes->centroCustoTexto,
            'item_contabil_id' => $dados->detalhes->itemContabilId,
            'item_contabil' => $dados->detalhes->itemContabil,
            'classe_valor_id' => $dados->detalhes->classeValorId,
            'classe_valor' => $dados->detalhes->classeValor,
            'evento_nome' => $dados->detalhes->eventoNome,
            'evento_descricao' => $dados->detalhes->eventoDescricao,
            'evento_cronograma' => $dados->detalhes->eventoCronograma,
            'ciente_em' => $dados->detalhes->cienteEm,
        ];
    }
}
