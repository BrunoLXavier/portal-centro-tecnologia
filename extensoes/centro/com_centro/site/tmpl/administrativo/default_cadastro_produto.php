<?php

/** Cadastro de produto (RN-107, Forms 893d0): material de consumo pede unidade de medida e link. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('cadastro_produto');
echo $campos->escolha('tipo_cadastro', 'COM_CENTRO_ADM_TIPO_CADASTRO', [
    'consumo' => 'COM_CENTRO_ADM_CADASTRO_CONSUMO',
    'servico' => 'COM_CENTRO_ADM_CADASTRO_SERVICO',
    'investimento' => 'COM_CENTRO_ADM_CADASTRO_INVESTIMENTO',
])
    . $campos->revela(
        'tipo_cadastro',
        'consumo',
        $campos->area('unidade_medida', 'COM_CENTRO_ADM_UNIDADE_MEDIDA')
            . $campos->area('link_comercializacao', 'COM_CENTRO_ADM_LINK_COMERCIALIZACAO')
    )
    . $campos->area('descricao', 'COM_CENTRO_ADM_DESCRICAO_PRODUTO', true, 'COM_CENTRO_ADM_DESCRICAO_PRODUTO_DICA')
    . $campos->anexo(new CampoDeAnexo('mat15_orcamento', 10, false), 'COM_CENTRO_ADM_MAT15')
    . $campos->area('observacoes', 'COM_CENTRO_ADM_OBSERVACOES', false);
