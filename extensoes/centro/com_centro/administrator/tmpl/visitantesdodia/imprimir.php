<?php

/**
 * RN-102 (resposta 5A): a folha do dia para imprimir, aberta com tmpl=component, sem o menu do painel; o navegador
 * abre a caixa de impressão sozinho.
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visitantesdodia\HtmlView $this */

$this->getDocument()->getWebAssetManager()
    ->addInlineStyle('@page{size:A4 landscape;margin:12mm}.centro-folha{font-size:12px}'
        . '.centro-folha .table td,.centro-folha .table th{padding:4px 6px}')
    ->addInlineScript('window.addEventListener("load",function(){window.print();});');
?>
<div class="centro-folha p-3">
    <h1 class="h4"><?php echo $this->escape($this->titulo); ?></h1>
    <?php include __DIR__ . '/default_tabela.php'; ?>
</div>
