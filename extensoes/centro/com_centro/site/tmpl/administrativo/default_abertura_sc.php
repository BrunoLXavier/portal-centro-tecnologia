<?php

/** Abertura de SC (tela 3 do mockup da fase 5): código e quantidade, rubrica, anexos obrigatórios, entrega. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('abertura_sc');
echo $campos->ordem([
    'codigo_produto' => fn (): string => $campos->area(
        'codigo_produto',
        'COM_CENTRO_ADM_CODIGO_PRODUTO',
        true,
        'COM_CENTRO_ADM_CODIGO_PRODUTO_DICA'
    ),
    'rubrica' => fn (): string => $campos->opcao('rubrica', 'COM_CENTRO_ADM_RUBRICA', Lista::Rubricas, true),
    ...$campos->documentos('obrigatorios', 10),
    DocumentosDoAnexo::OUTROS => fn (): string => $campos->outros(),
]);
include __DIR__ . '/default_entrega.php';
