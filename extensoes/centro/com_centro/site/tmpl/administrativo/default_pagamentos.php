<?php

/**
 * Pagamentos (tela 5 do mockup da fase 5, Forms 0a5d1): SENAI CETIQT pede o tipo de pagamento, os anexos dele e o
 * CR do projeto; FIRJAN SENAI pede o documento, a forma de pagamento (dados bancários cifrados ou boleto), a rubrica,
 * o tipo de despesa com os seus anexos, o problema com o fornecedor e o fecho contábil.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('pagamentos');
$anexo = static fn (string $nome, int $maximo, string $rotulo): string
    => $campos->anexo(new CampoDeAnexo($nome, $maximo), $rotulo, $rotulo . '_DICA');
// RN-147: um campo para cada documento.
$documentos = static fn (string $grupo, int $maximo): string => $campos->documentosJuntos($grupo, $maximo);
$cetiqt = $campos->escolha('tipo_pagamento', 'COM_CENTRO_ADM_TIPO_PAGAMENTO', [
    'notas_fiscais' => 'COM_CENTRO_ADM_PAGAMENTO_NOTAS_FISCAIS',
    'reembolsos' => 'COM_CENTRO_ADM_PAGAMENTO_REEMBOLSOS',
    'taxas' => 'COM_CENTRO_ADM_PAGAMENTO_TAXAS',
])
    . $campos->revela('tipo_pagamento', 'notas_fiscais', $documentos('anexos_notas_fiscais', 4))
    . $campos->revela(
        'tipo_pagamento',
        'reembolsos',
        $documentos('anexos_reembolsos', 10)
    )
    . $campos->revela('tipo_pagamento', 'taxas', $documentos('anexos_taxas', 10))
    . $campos->texto('cr_projeto', 'COM_CENTRO_ADM_CR_PROJETO', true, 'maxlength="100"')
    . $campos->area('observacoes', 'COM_CENTRO_ADM_OBSERVACOES', false);
$despesa = $campos->escolha('tipo_despesa', 'COM_CENTRO_ADM_TIPO_DESPESA', [
    'compra_direta' => 'COM_CENTRO_ADM_DESPESA_COMPRA_DIRETA',
    'pedido_compras' => 'COM_CENTRO_ADM_DESPESA_PEDIDO_COMPRAS',
    'contrato_locacao' => 'COM_CENTRO_ADM_DESPESA_CONTRATO_LOCACAO',
    'ci_boletos' => 'COM_CENTRO_ADM_DESPESA_CI_BOLETOS',
    'rpci' => 'COM_CENTRO_ADM_DESPESA_RPCI',
])
    . $campos->revela('tipo_despesa', 'compra_direta', $campos->texto(
        'codigo_produto_servico',
        'COM_CENTRO_ADM_CODIGO_PRODUTO_SERVICO'
    ))
    . $campos->revela('tipo_despesa', 'pedido_compras', $campos->texto(
        'numero_pedido_compras',
        'COM_CENTRO_ADM_NUMERO_PEDIDO_COMPRAS'
    ))
    . $campos->revela('tipo_despesa', 'contrato_locacao', $campos->texto(
        'numero_pedido_contrato',
        'COM_CENTRO_ADM_NUMERO_PEDIDO_CONTRATO'
    ))
    . $campos->revela('tipo_despesa', 'compra_direta|pedido_compras|contrato_locacao', $documentos('nf_danfe', 10))
    . $campos->revela(
        'tipo_despesa',
        'ci_boletos',
        $campos->simOuNao('contabeis_no_documento', 'COM_CENTRO_ADM_CONTABEIS_NO_DOCUMENTO')
            . $anexo('ci_documentos', 10, 'COM_CENTRO_ADM_ANEXOS_CI')
    )
    . $campos->revela(
        'tipo_despesa',
        'rpci',
        $campos->texto('numero_pedido_rpci', 'COM_CENTRO_ADM_NUMERO_PEDIDO_RPCI')
            . $documentos('rpci', 10)
    );
$firjan = $campos->escolha('tipo_documento', 'COM_CENTRO_ADM_TIPO_DOCUMENTO', [
    'servico' => 'COM_CENTRO_ADM_DOCUMENTO_SERVICO',
    'material' => 'COM_CENTRO_ADM_DOCUMENTO_MATERIAL',
    'taxas_boletos_ci' => 'COM_CENTRO_ADM_DOCUMENTO_TAXAS_BOLETOS_CI',
    'rpci' => 'COM_CENTRO_ADM_DOCUMENTO_RPCI',
])
    . $campos->texto('numero_documento', 'COM_CENTRO_ADM_NUMERO_DOCUMENTO', true, 'maxlength="100"')
    . $campos->escolha('controlados', 'COM_CENTRO_ADM_CONTROLADOS', [
        'policia_federal' => 'COM_CENTRO_ADM_CONTROLADOS_POLICIA_FEDERAL',
        'exercito' => 'COM_CENTRO_ADM_CONTROLADOS_EXERCITO',
        'nao_se_aplica' => 'COM_CENTRO_ADM_CONTROLADOS_NAO_SE_APLICA',
    ])
    . $campos->escolha('forma_pagamento', 'COM_CENTRO_ADM_FORMA_PAGAMENTO', [
        'dados_bancarios' => 'COM_CENTRO_ADM_FORMA_DADOS_BANCARIOS',
        'boleto' => 'COM_CENTRO_ADM_FORMA_BOLETO',
    ])
    . $campos->revela(
        'forma_pagamento',
        'dados_bancarios',
        $campos->texto('banco', 'COM_CENTRO_ADM_BANCO', true, 'maxlength="50" autocomplete="off"')
            . $campos->texto('agencia', 'COM_CENTRO_ADM_AGENCIA', true, 'maxlength="20" autocomplete="off"')
            . $campos->texto('conta', 'COM_CENTRO_ADM_CONTA', true, 'maxlength="30" autocomplete="off"')
            . '<p class="form-text">' . \Joomla\CMS\Language\Text::_('COM_CENTRO_ADM_BANCARIOS_CIFRADOS') . '</p>'
    )
    . $campos->revela(
        'forma_pagamento',
        'boleto',
        $campos->texto('vencimento', 'COM_CENTRO_ADM_VENCIMENTO', true, 'type="date" data-aviso-data="vencimento"')
    )
    . $campos->opcao('rubrica', 'COM_CENTRO_ADM_RUBRICA', Lista::Rubricas, true)
    . $despesa
    . $campos->simOuNao('problema_fornecedor', 'COM_CENTRO_ADM_PROBLEMA_FORNECEDOR')
    . $campos->revela(
        'problema_fornecedor',
        '1',
        $campos->area('problema_descricao', 'COM_CENTRO_ADM_PROBLEMA_DESCRICAO')
    )
    . $campos->contabil(false);
// Tudo depende do CNPJ: os campos seguem a configuração um a um, na ordem deste leiaute.
echo $campos->ordem(['cnpj' => fn (): string => $campos->escolha('cnpj', 'COM_CENTRO_ADM_CNPJ', [
    'firjan_senai' => 'COM_CENTRO_ADM_CNPJ_FIRJAN_SENAI',
    'senai_cetiqt' => 'COM_CENTRO_ADM_CNPJ_SENAI_CETIQT',
])
    . $campos->revela('cnpj', 'senai_cetiqt', $cetiqt)
    . $campos->revela('cnpj', 'firjan_senai', $firjan)
    . $campos->revela('cnpj', 'firjan_senai|senai_cetiqt', $campos->outros())]);
