<?php

/**
 * Tela 2: todas as notícias (RF-30), com filtro por categoria, busca no título (filtro nativo "filter-search",
 * RF-53) e "Ver mais", que mostra mais itens na mesma página e funciona sem JavaScript. Fora da árvore de
 * Notícias, vale a lista nativa.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */

$caminho = (string) $this->category->path;
if ($caminho !== 'noticias' && !str_starts_with($caminho, 'noticias/')) {
    require JPATH_SITE . '/components/com_content/tmpl/category/default.php';

    return;
}

$raiz = $this->category;
while ($raiz->path !== 'noticias' && $raiz->getParent() !== null) {
    $raiz = $raiz->getParent();
}
$filtros = array_merge([$raiz], $raiz->getChildren());
$mais = clone Uri::getInstance();
$mais->setVar('limit', (string) ($this->pagination->limit + 10));
$temMais = $this->pagination->pagesTotal > 1;
$busca = (string) $this->state->get('list.filter', '');
$aqui = Route::_(RouteHelper::getCategoryRoute($this->category->id));
// O filtro nativo fica guardado na sessão; limpar é mandar a busca vazia.
$limpar = new Uri($aqui);
$limpar->setVar('filter-search', '');
?>
<div class="centro-noticias">
    <h1><?php echo Text::_('TPL_CENTRO_NOTICIAS_TITULO'); ?></h1>
    <nav class="filtros" aria-label="<?php echo Text::_('TPL_CENTRO_NOTICIAS_FILTRO'); ?>">
        <?php foreach ($filtros as $posicao => $filtro) : ?>
            <?php $atual = (int) $filtro->id === (int) $this->category->id; ?>
            <?php $nome = $posicao === 0 ? Text::_('TPL_CENTRO_NOTICIAS_TODAS_CATEGORIAS') : $filtro->title; ?>
            <a class="filtro<?php echo $atual ? ' filtro--atual" aria-current="page' : ''; ?>"
                href="<?php echo Route::_(RouteHelper::getCategoryRoute($filtro->id)); ?>">
                <?php echo $this->escape($nome); ?>
            </a>
        <?php endforeach; ?>
    </nav>
    <form class="busca" method="get" action="<?php echo $aqui; ?>" role="search">
        <input class="form-control" type="search" name="filter-search" value="<?php echo $this->escape($busca); ?>"
            placeholder="<?php echo Text::_('TPL_CENTRO_NOTICIAS_BUSCA'); ?>"
            aria-label="<?php echo Text::_('TPL_CENTRO_NOTICIAS_BUSCA'); ?>">
        <button class="btn btn-primary" type="submit"><?php echo Text::_('TPL_CENTRO_BUSCAR'); ?></button>
    </form>
    <?php if ($busca !== '') : ?>
        <a class="busca__limpar" href="<?php echo $this->escape($limpar->toString()); ?>">
            <?php echo Text::_('TPL_CENTRO_LIMPAR_BUSCA'); ?></a>
    <?php endif; ?>
    <?php if ($this->items === []) : ?>
        <p><?php echo Text::_($busca === '' ? 'TPL_CENTRO_NOTICIAS_VAZIA' : 'TPL_CENTRO_NOTICIAS_NADA'); ?></p>
    <?php endif; ?>
    <?php foreach ($this->items as $item) : ?>
        <?php echo LayoutHelper::render('centro.noticia_item', Noticia::paraLista($item)); ?>
    <?php endforeach; ?>
    <?php if ($temMais) : ?>
        <a class="btn btn-outline-primary w-100 mt-2" href="<?php echo $this->escape($mais->toString()); ?>">
            <?php echo Text::_('TPL_CENTRO_NOTICIAS_MAIS'); ?></a>
    <?php endif; ?>
    <?php $edicoes = CentroComponent::instancia()->edicoes(); ?>
    <?php $quantas = $edicoes->quantasPublicadas(); ?>
    <h2 id="edicoes"><?php echo Text::_('TPL_CENTRO_EDICOES_TITULO'); ?></h2>
    <?php foreach ($edicoes->publicadas() as $edicao) : ?>
        <div class="card card-body mb-2 d-flex flex-row justify-content-between gap-3">
            <a class="noticia__titulo" href="<?php echo Noticia::link($edicao); ?>">
                <?php echo $this->escape(EdicoesDaConecta::rotulo($edicao)); ?></a>
            <?php $total = $quantas[(int) $edicao->id] ?? 0; ?>
            <span class="small"><?php echo Text::plural('TPL_CENTRO_EDICOES_N_NOTICIAS', $total); ?></span>
        </div>
    <?php endforeach; ?>
</div>
