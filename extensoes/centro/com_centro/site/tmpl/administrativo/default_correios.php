<?php

/** Correios (tela 4 do mockup da fase 5, Forms 222a1): devolução pede a autorização; seguro pede valor e CEP. */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('correios');
echo $campos->escolha('forma_envio', 'COM_CENTRO_ADM_FORMA_ENVIO', [
    'sedex' => 'COM_CENTRO_ADM_ENVIO_SEDEX',
    'sedex10' => 'COM_CENTRO_ADM_ENVIO_SEDEX10',
    'sedex12' => 'COM_CENTRO_ADM_ENVIO_SEDEX12',
    'pac' => 'COM_CENTRO_ADM_ENVIO_PAC',
    'carta' => 'COM_CENTRO_ADM_ENVIO_CARTA',
    'devolucao' => 'COM_CENTRO_ADM_ENVIO_DEVOLUCAO',
])
    . '<p class="form-text">' . \Joomla\CMS\Language\Text::_('COM_CENTRO_ADM_CAIXA_DICA') . '</p>'
    . $campos->revela(
        'forma_envio',
        'devolucao',
        $campos->texto('autorizacao_postagem', 'COM_CENTRO_ADM_AUTORIZACAO', true, 'maxlength="50"')
    )
    . $campos->simOuNao('com_ar', 'COM_CENTRO_ADM_COM_AR')
    . $campos->simOuNao('seguro', 'COM_CENTRO_ADM_SEGURO')
    . $campos->revela(
        'seguro',
        '1',
        $campos->texto('valor_conteudo', 'COM_CENTRO_ADM_VALOR_CONTEUDO', true, 'inputmode="decimal"')
    )
    . $campos->texto('remetente', 'COM_CENTRO_ADM_REMETENTE', true, 'maxlength="255"')
    . $campos->texto('destinatario', 'COM_CENTRO_ADM_DESTINATARIO', true, 'maxlength="255"')
    . $campos->revela(
        'seguro',
        '1',
        $campos->texto('cep', 'COM_CENTRO_ADM_CEP', true, 'inputmode="numeric" maxlength="9"')
    )
    . $campos->area('descricao_item', 'COM_CENTRO_ADM_DESCRICAO_ITEM');
