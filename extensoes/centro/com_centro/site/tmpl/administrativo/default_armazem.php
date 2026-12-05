<?php

/** Armazém, SA/almoxarifado (RN-107, Forms f5913): código e quantidade, de acordo e orçamento, entrega. */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('armazem');
$item = [];
include __DIR__ . '/default_item.php';
