<?php

/**
 * Notícia numa lista (página inicial, "Todas as notícias", "Mais notícias"). Em destaque, a foto ocupa o topo
 * do cartão em 16:9; nas demais, miniatura quadrada de 72 px ao lado. Sem foto, o cartão fica só com o texto,
 * alinhado aos outros (RN-33, critério 13). O cartão todo, com a foto, leva à notícia (chamado 67).
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') or die;

/** @var array{titulo: string, link: string, meta: string, imagem: string, alt: string, destaque: bool} $displayData */

$noticia = $displayData;
$imagem = $noticia['imagem'] === '' ? '' : HTMLHelper::_('cleanImageURL', $noticia['imagem'])->url;
$atributos = static fn (string $classe): string => 'class="' . $classe . '" src="' . htmlspecialchars($imagem)
    . '" alt="' . htmlspecialchars($noticia['alt']) . '" loading="lazy"';
?>
<article class="card noticia position-relative<?php echo $noticia['destaque'] ? ' noticia--destaque' : ''; ?>">
    <?php if ($imagem !== '' && $noticia['destaque']) : ?>
        <img <?php echo $atributos('noticia__foto'); ?>>
    <?php endif; ?>
    <div class="noticia__corpo">
        <?php if ($imagem !== '' && !$noticia['destaque']) : ?>
            <img <?php echo $atributos('noticia__miniatura'); ?> width="72" height="72">
        <?php endif; ?>
        <div>
            <div class="noticia__meta"><?php echo htmlspecialchars($noticia['meta']); ?></div>
            <a class="noticia__titulo stretched-link" href="<?php echo htmlspecialchars($noticia['link']); ?>">
                <?php echo htmlspecialchars($noticia['titulo']); ?></a>
        </div>
    </div>
</article>
