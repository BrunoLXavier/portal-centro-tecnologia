<?php

/**
 * Tela 1: notícia, com a foto no topo na largura da coluna, categoria e data, título, texto e mais duas notícias
 * (RF-30), com a ligação para a edição da Conecta News de que faz parte. Na categoria Conecta News, a página da
 * edição (default_edicao.php). Fora dessas duas, vale a nativa.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Categories\Categories;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$item = $this->item;
$categoria = Categories::getInstance('Content')->get((int) $item->catid);
$caminho = (string) $categoria?->path;
if ($caminho === 'conecta-news') {
    echo $this->loadTemplate('edicao');

    return;
}
if ($caminho !== 'noticias' && !str_starts_with($caminho, 'noticias/')) {
    require JPATH_SITE . '/components/com_content/tmpl/article/default.php';

    return;
}

$edicao = CentroComponent::instancia()->edicoes()->edicaoDaNoticia((int) $item->id);
$imagens = new Registry($item->images);
$foto = (string) $imagens->get('image_fulltext', $imagens->get('image_intro', ''));
$alt = (string) $imagens->get('image_fulltext_alt', $imagens->get('image_intro_alt', ''));
$outras = Factory::getApplication()->bootComponent('com_content')->getMVCFactory()
    ->createModel('Articles', 'Site', ['ignore_request' => true]);
$outras->setState('params', Factory::getApplication()->getParams());
$raiz = $categoria;
while ($raiz !== null && $raiz->path !== 'noticias') {
    $raiz = $raiz->getParent();
}
$outras->setState('filter.category_id', (int) $raiz?->id);
$outras->setState('filter.subcategories', true);
$outras->setState('filter.max_category_levels', 3);
$outras->setState('filter.published', 1);
$outras->setState('filter.article_id', (int) $item->id);
$outras->setState('filter.article_id.include', false);
$outras->setState('list.ordering', 'a.publish_up');
$outras->setState('list.direction', 'DESC');
$outras->setState('list.start', 0);
$outras->setState('list.limit', 2);
?>
<article class="centro-noticia">
    <?php if ($foto !== '') : ?>
        <img class="centro-noticia__foto" src="<?php echo $this->escape(HTMLHelper::_('cleanImageURL', $foto)->url); ?>"
            alt="<?php echo $this->escape($alt); ?>">
    <?php endif; ?>
    <div class="noticia__meta"><?php echo $this->escape(
        $item->category_title . ', ' . Formato::dataLonga((string) $item->publish_up)
    ); ?></div>
    <h1><?php echo $this->escape($item->title); ?></h1>
    <div class="centro-noticia__texto"><?php echo $item->text; ?></div>
    <?php if ($edicao !== null && (int) $edicao->state === 1) : ?>
        <div class="card card-body mb-2">
            <div class="noticia__meta"><?php echo Text::_('TPL_CENTRO_EDICAO_FAZ_PARTE'); ?></div>
            <?php $nome = Text::sprintf('TPL_CENTRO_EDICAO_DE', mb_strtolower(EdicoesDaConecta::rotulo($edicao))); ?>
            <a href="<?php echo Noticia::link($edicao); ?>"><?php echo $this->escape($nome); ?></a>
        </div>
    <?php endif; ?>
</article>
<?php $maisNoticias = $outras->getItems(); ?>
<?php if ($maisNoticias !== []) : ?>
    <h2><?php echo Text::_('TPL_CENTRO_NOTICIAS_MAIS_NOTICIAS'); ?></h2>
    <?php foreach ($maisNoticias as $outra) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', Noticia::paraLista($outra)); ?>
    <?php endforeach; ?>
<?php endif; ?>
