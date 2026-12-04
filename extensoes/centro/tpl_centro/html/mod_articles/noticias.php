<?php

/**
 * Bloco Notícias da página inicial: as duas mais recentes, a primeira em destaque, e como terceiro item a edição
 * publicada mais recente da Conecta News (RN-33).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var list<object> $list */
/** @var \Joomla\Registry\Registry $params */

$todas = (int) $params->get('todas_as_noticias', 0);
?>
<section class="bloco-noticias">
    <h2><?php echo Text::_('TPL_CENTRO_NOTICIAS_TITULO'); ?></h2>
    <?php foreach (array_values($list ?? []) as $posicao => $item) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', Noticia::paraLista($item, $posicao === 0)); ?>
    <?php endforeach; ?>
    <?php $edicao = CentroComponent::instancia()->edicoes()->maisRecentePublicada(); ?>
    <?php if ($edicao !== null) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', Noticia::edicaoParaLista($edicao)); ?>
    <?php endif; ?>
    <?php if ($todas > 0) : ?>
        <a class="btn btn-outline-primary mt-1" href="<?php echo Route::_('index.php?Itemid=' . $todas); ?>">
            <?php echo Text::_('TPL_CENTRO_NOTICIAS_TODAS'); ?></a>
    <?php endif; ?>
</section>
