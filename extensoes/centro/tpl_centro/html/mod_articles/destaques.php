<?php

/**
 * Bloco Notícias da página inicial, primeira parte: as notícias marcadas "Em destaque" no painel, com a foto no
 * topo do cartão, sem as de edições já publicadas da Conecta News (RN-33, chamado 31, resposta 2D). O título do
 * bloco vem do tema.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

/** @var list<object> $list */
/** @var \Joomla\Registry\Registry $params */
?>
<div class="noticias-em-destaque">
    <?php foreach (Noticia::semAsDeEdicoesPublicadas(array_values($list ?? []), $params) as $item) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', Noticia::paraLista($item, true)); ?>
    <?php endforeach; ?>
</div>
