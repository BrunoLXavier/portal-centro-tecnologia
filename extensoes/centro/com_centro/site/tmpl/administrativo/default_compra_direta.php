<?php

/** Compra direta, até R$ 920 (RN-107, Forms 1d604): o link de referência e o mesmo trecho do armazém. */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('compra_direta');
$item = ['link_referencia' => fn (): string => $campos->area('link_referencia', 'COM_CENTRO_ADM_LINK_REFERENCIA')];
include __DIR__ . '/default_item.php';
