<?php

/**
 * Bloco Notícias da página inicial, depois dos destaques: as mais recentes fora do destaque, só em texto, na
 * quantidade do módulo, sem as de edições já publicadas da Conecta News (RN-33, chamado 31, resposta 2D).
 * No fim, "Todas as notícias" e o botão "Conecta News". O título do bloco vem do tema.
 */

declare(strict_types=1);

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
    <?php foreach (Noticia::semAsDeEdicoesPublicadas(array_values($list ?? []), $params) as $item) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', ['imagem' => ''] + Noticia::paraLista($item)); ?>
    <?php endforeach; ?>
    <div class="d-flex flex-wrap gap-2 mt-1">
        <?php if ($todas > 0) : ?>
            <a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?Itemid=' . $todas); ?>">
                <?php echo Text::_('TPL_CENTRO_NOTICIAS_TODAS'); ?></a>
        <?php endif; ?>
        <a class="btn btn-outline-primary" href="<?php echo Noticia::linkDaConecta(); ?>">
            <?php echo Text::_('TPL_CENTRO_CONECTA_NOME'); ?></a>
    </div>
</div>
