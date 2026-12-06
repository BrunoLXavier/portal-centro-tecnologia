<?php

/**
 * RN-168: os momentos que o pedido já guarda, do mais antigo ao mais novo.
 *
 * @var list<array{string, string}> $displayData quando (texto pronto) e o que houve (HTML)
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

?>
<ol class="centro-tempo">
    <?php foreach ($displayData as [$quando, $oQue]) : ?>
    <li><time><?php echo htmlspecialchars($quando, ENT_QUOTES, 'UTF-8'); ?></time> <?php echo $oQue; ?></li>
    <?php endforeach; ?>
</ol>
