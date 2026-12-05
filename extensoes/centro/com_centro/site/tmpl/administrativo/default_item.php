<?php

/** O trecho comum ao armazém e à compra direta: código e quantidade, de acordo e orçamento, entrega e contábil. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\Helper\CamposDoCaminho $campos */

echo $campos->area('codigo_produto', 'COM_CENTRO_ADM_CODIGO_PRODUTO', true, 'COM_CENTRO_ADM_CODIGO_PRODUTO_DICA')
    . $campos->anexo(
        new CampoDeAnexo('de_acordo', 4, true),
        'COM_CENTRO_ADM_DE_ACORDO',
        'COM_CENTRO_ADM_DE_ACORDO_DICA'
    );
include __DIR__ . '/default_entrega.php';
