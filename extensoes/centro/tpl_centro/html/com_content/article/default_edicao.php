<?php

/**
 * Tela 3: edição da Conecta News, com título, data de publicação, apresentação e as notícias publicadas
 * marcadas com ela, agrupadas por categoria ou coluna (RN-34), e as ligações para a anterior e para todas.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$item = $this->item;
$edicoes = CentroComponent::instancia()->edicoes();
$grupos = [];
foreach ($edicoes->noticias((int) $item->id, true) as $noticia) {
    $grupos[(string) $noticia->category_title][] = $noticia;
}
$edicao = $edicoes->edicao((int) $item->id);
$anterior = $edicao === null ? null : $edicoes->anterior($edicao);
?>
<article class="centro-edicao">
    <div class="noticia__meta"><?php echo Text::_('TPL_CENTRO_EDICAO_NEWSLETTER'); ?></div>
    <h1><?php echo $this->escape($item->title); ?></h1>
    <p class="small"><?php echo $this->escape(
        Text::sprintf('TPL_CENTRO_EDICAO_PUBLICADA_EM', Formato::dataLonga((string) $item->publish_up))
    ); ?></p>
    <div class="centro-noticia__texto"><?php echo $item->text; ?></div>
    <?php if ($grupos === []) : ?>
        <p><?php echo Text::_('TPL_CENTRO_EDICAO_VAZIA'); ?></p>
    <?php endif; ?>
    <?php foreach ($grupos as $categoria => $noticias) : ?>
        <h2><?php echo $this->escape($categoria); ?></h2>
        <?php foreach ($noticias as $noticia) : ?>
            <div class="card card-body mb-2">
                <a class="noticia__titulo" href="<?php echo Noticia::link($noticia); ?>">
                    <?php echo $this->escape((string) $noticia->title); ?></a>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <div class="d-flex gap-2 mt-3">
        <?php if ($anterior !== null) : ?>
            <a class="btn btn-outline-primary flex-fill" href="<?php echo Noticia::link($anterior); ?>">
                <?php echo Text::_('TPL_CENTRO_EDICAO_ANTERIOR'); ?></a>
        <?php endif; ?>
        <a class="btn btn-outline-primary flex-fill" href="<?php echo Noticia::linkDeTodas('edicoes'); ?>">
            <?php echo Text::_('TPL_CENTRO_EDICAO_TODAS'); ?></a>
    </div>
</article>
