<?php

/** Abertura de SC (tela 3 do mockup da fase 5): código e quantidade, rubrica, anexos obrigatórios, entrega. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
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
    'obrigatorios' => fn (): string => $campos->anexo(
        new CampoDeAnexo('obrigatorios', 10, true),
        'COM_CENTRO_ADM_ANEXOS_SC',
        'COM_CENTRO_ADM_ANEXOS_SC_DICA'
    ),
]);
include __DIR__ . '/default_entrega.php';
