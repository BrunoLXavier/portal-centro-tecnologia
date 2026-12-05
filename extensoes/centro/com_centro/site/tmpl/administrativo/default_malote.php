<?php

/** Malote (RN-107, Forms 614c0): remetente, destinatário e breve descrição do item. */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('malote');
echo $campos->ordem([
    'remetente' => fn (): string => $campos->texto('remetente', 'COM_CENTRO_ADM_REMETENTE', true, 'maxlength="255"'),
    'destinatario' => fn (): string
        => $campos->texto('destinatario', 'COM_CENTRO_ADM_DESTINATARIO', true, 'maxlength="255"'),
    'descricao_item' => fn (): string => $campos->area('descricao_item', 'COM_CENTRO_ADM_DESCRICAO_ITEM'),
]);
