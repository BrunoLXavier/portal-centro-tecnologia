<?php

/**
 * Bloco Notícias da página inicial, depois dos destaques: as mais recentes fora do destaque, só em texto, na
 * quantidade do módulo, e por fim a edição publicada mais recente da Conecta News (RN-33, chamado 31).
 * O título do bloco vem do tema.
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
<div class="noticias-em-texto">
    <?php foreach (array_values($list ?? []) as $item) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', ['imagem' => ''] + Noticia::paraLista($item)); ?>
    <?php endforeach; ?>
    <?php $edicao = CentroComponent::instancia()->edicoes()->maisRecentePublicada(); ?>
    <?php if ($edicao !== null) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', Noticia::edicaoParaLista($edicao)); ?>
    <?php endif; ?>
    <?php if ($todas > 0) : ?>
        <a class="btn btn-outline-primary mt-1" href="<?php echo Route::_('index.php?Itemid=' . $todas); ?>">
            <?php echo Text::_('TPL_CENTRO_NOTICIAS_TODAS'); ?></a>
    <?php endif; ?>
</div>
