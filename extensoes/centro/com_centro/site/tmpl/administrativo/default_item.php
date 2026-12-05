<?php

/** O trecho comum ao armazém e à compra direta: código e quantidade, de acordo e orçamento, na ordem de cada tipo. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\Helper\CamposDoCaminho $campos */

/** @var array<string, Closure(): string> $item os trechos que o tipo já tem, se tiver */

echo $campos->ordem([
    ...$item,
    'codigo_produto' => fn (): string => $campos->area(
        'codigo_produto',
        'COM_CENTRO_ADM_CODIGO_PRODUTO',
        true,
        'COM_CENTRO_ADM_CODIGO_PRODUTO_DICA'
    ),
    ...$campos->documentos('de_acordo', 4),
    DocumentosDoAnexo::OUTROS => fn (): string => $campos->outros(),
]);
include __DIR__ . '/default_entrega.php';
