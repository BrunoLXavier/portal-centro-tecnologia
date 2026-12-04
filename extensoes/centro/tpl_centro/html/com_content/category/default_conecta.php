<?php

/**
 * Lista da Conecta News (RN-45, mockup 2026-12-04-achados-70-a-73, tela 4), no padrão de "Todas as notícias":
 * filtro por ano, busca no nome da edição e nos títulos das notícias e "Ver mais". Cada edição mostra o banner,
 * o mês e as três primeiras notícias, com a seção.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\ListaDaConecta;
use Firjan\Component\Centro\Site\Helper\ListaDaTela;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */

$entrada = Factory::getApplication()->getInput();
$lista = ListaDaTela::ler($entrada, 'edicoes');
$ano = $entrada->getInt('ano', 0);
$aqui = Route::_(RouteHelper::getCategoryRoute($this->category->id));
$comAno = static function (int $valor) use ($aqui): string {
    $endereco = new Uri($aqui);
    if ($valor > 0) {
        $endereco->setVar('ano', (string) $valor);
    }

    return $endereco->toString();
};
$edicoes = $lista->cortar(array_map(
    static fn (array $edicao): object => (object) $edicao,
    ListaDaConecta::edicoes($ano, $lista->busca)
));
?>
<div class="centro-noticias centro-conecta">
    <h1><?php echo Text::_('TPL_CENTRO_CONECTA_NOME'); ?></h1>
    <nav class="filtros" aria-label="<?php echo Text::_('TPL_CENTRO_CONECTA_FILTRO'); ?>">
        <?php foreach ([0, ...ListaDaConecta::anos()] as $opcao) : ?>
            <a class="filtro<?php echo $opcao === $ano ? ' filtro--atual" aria-current="page' : ''; ?>"
                href="<?php echo $this->escape($comAno($opcao)); ?>">
                <?php echo $opcao === 0 ? Text::_('TPL_CENTRO_CONECTA_TODAS') : $opcao; ?></a>
        <?php endforeach; ?>
    </nav>
    <form class="busca" method="get" action="<?php echo $aqui; ?>" role="search">
        <?php if ($ano > 0) : ?>
            <input type="hidden" name="ano" value="<?php echo $ano; ?>">
        <?php endif; ?>
        <input class="form-control" type="search" name="<?php echo $lista->campoDaBusca(); ?>"
            value="<?php echo $this->escape($lista->busca); ?>"
            placeholder="<?php echo Text::_('TPL_CENTRO_CONECTA_BUSCA'); ?>"
            aria-label="<?php echo Text::_('TPL_CENTRO_CONECTA_BUSCA'); ?>">
        <button class="btn btn-primary" type="submit"><?php echo Text::_('TPL_CENTRO_BUSCAR'); ?></button>
    </form>
    <?php if ($lista->busca !== '') : ?>
        <a class="busca__limpar" href="<?php echo $this->escape($comAno($ano)); ?>">
            <?php echo Text::_('TPL_CENTRO_LIMPAR_BUSCA'); ?></a>
    <?php endif; ?>
    <?php if ($edicoes === []) : ?>
        <p><?php echo Text::_($lista->busca === '' ? 'TPL_CENTRO_CONECTA_VAZIA' : 'TPL_CENTRO_NOTICIAS_NADA'); ?></p>
    <?php endif; ?>
    <div id="edicoes">
        <?php foreach ($edicoes as $item) : ?>
            <?php $banner = Noticia::fotos($item->edicao, [])[0] ?? null; ?>
            <article class="card card-body mb-2 conecta-lista__edicao">
                <div class="conecta-lista__corpo">
                    <?php if ($banner !== null) : ?>
                        <img class="conecta-lista__banner" width="72" height="72" loading="lazy" alt=""
                            src="<?php echo $this->escape(HTMLHelper::_('cleanImageURL', $banner['foto'])->url); ?>">
                    <?php else : ?>
                        <?php // Edição sem banner: a imagem padrão do tema (achado 87). ?>
                        <img class="conecta-lista__banner" width="72" height="72" loading="lazy" alt=""
                            src="<?php echo Uri::root(true); ?>/media/templates/site/centro/images/conecta-padrao.svg">
                    <?php endif; ?>
                    <div class="flex-fill">
                        <div class="noticia__meta"><?php echo Text::_('TPL_CENTRO_CONECTA_EDICAO'); ?></div>
                        <h2 class="noticia__titulo"><?php echo $this->escape($item->rotulo); ?></h2>
                        <ul class="conecta-lista__noticias">
                            <?php foreach ($item->noticias as $noticia) : ?>
                                <?php $secao = $this->escape($noticia['secao']); ?>
                                <li>
                                    <?php if ($secao !== '') : ?>
                                        <span class="conecta-lista__secao"><?php echo $secao; ?></span>
                                    <?php endif; ?>
                                    <?php echo $this->escape($noticia['titulo']); ?></li>
                            <?php endforeach; ?>
                            <?php $resto = $item->total - count($item->noticias); ?>
                            <?php if ($resto > 0) : ?>
                                <li class="small"><?php echo Text::plural('TPL_CENTRO_CONECTA_E_MAIS', $resto); ?></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>
                <a class="btn btn-outline-primary w-100 mt-2" href="<?php echo Noticia::link($item->edicao); ?>">
                    <?php echo Text::_('TPL_CENTRO_CONECTA_ABRIR'); ?>
                    <span class="visually-hidden">: <?php echo $this->escape($item->rotulo); ?></span></a>
            </article>
        <?php endforeach; ?>
    </div>
    <?php if ($lista->temMais) : ?>
        <a class="btn btn-outline-primary w-100 mt-2" href="<?php echo $this->escape($lista->enderecoDeVerMais()); ?>">
            <?php echo Text::_('TPL_CENTRO_NOTICIAS_MAIS'); ?></a>
    <?php endif; ?>
</div>
