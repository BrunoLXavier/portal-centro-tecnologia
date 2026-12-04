<?php

/**
 * Fotos da notícia (RN-44, chamado 68): com uma, a foto na largura da coluna; com mais, um carrossel do Bootstrap
 * do Joomla, com setas, marcadores e a descrição de cada foto como texto alternativo.
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var array{id: string, fotos: list<array{foto: string, descricao: string}>} $displayData */

$id = $displayData['id'];
$fotos = array_map(static fn (array $foto): array => [
    'src' => htmlspecialchars(HTMLHelper::_('cleanImageURL', $foto['foto'])->url),
    'alt' => htmlspecialchars($foto['descricao']),
], $displayData['fotos']);
if ($fotos === []) {
    return;
}
if (count($fotos) === 1) {
    echo '<img class="centro-noticia__foto" src="' . $fotos[0]['src'] . '" alt="' . $fotos[0]['alt'] . '">';

    return;
}
// Sem troca automática: quem lê passa as fotos.
HTMLHelper::_('bootstrap.carousel', '.carousel', ['interval' => 0]);
?>
<div id="<?php echo $id; ?>" class="carousel slide centro-carrossel" data-bs-interval="false">
    <div class="carousel-indicators">
        <?php foreach ($fotos as $posicao => $foto) : ?>
            <button type="button" data-bs-target="#<?php echo $id; ?>" data-bs-slide-to="<?php echo $posicao; ?>"
                <?php echo $posicao === 0 ? 'class="active" aria-current="true"' : ''; ?>
                aria-label="<?php echo Text::sprintf('TPL_CENTRO_FOTO_N', $posicao + 1); ?>"></button>
        <?php endforeach; ?>
    </div>
    <div class="carousel-inner">
        <?php foreach ($fotos as $posicao => $foto) : ?>
            <div class="carousel-item<?php echo $posicao === 0 ? ' active' : ''; ?>">
                <img class="centro-noticia__foto" src="<?php echo $foto['src']; ?>" alt="<?php echo $foto['alt']; ?>"
                    loading="<?php echo $posicao === 0 ? 'eager' : 'lazy'; ?>">
            </div>
        <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#<?php echo $id; ?>" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden"><?php echo Text::_('TPL_CENTRO_FOTO_ANTERIOR'); ?></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#<?php echo $id; ?>" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden"><?php echo Text::_('TPL_CENTRO_FOTO_SEGUINTE'); ?></span>
    </button>
</div>
