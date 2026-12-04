<?php

/**
 * Tela 3: edição da Conecta News no estilo do e-mail (RN-34, chamado 68, mockup 2026-12-04-chamados-66-a-69):
 * faixa azul com o logo, o banner (a foto do artigo da edição) e o mês; depois as notícias publicadas da edição,
 * por seção, na ordem da lista "Seções da Conecta News"; por fim, a anterior e todas as edições.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Article\HtmlView $this */

$item = $this->item;
$centro = CentroComponent::instancia();
$edicoes = $centro->edicoes();
$noticias = $edicoes->noticias((int) $item->id, true);
$extras = $edicoes->extras()->deArtigos(array_map(static fn (object $noticia): int => (int) $noticia->id, $noticias));
$porSecao = [];
foreach ($noticias as $noticia) {
    $porSecao[$extras[(int) $noticia->id]['secao']][] = $noticia;
}
$secoes = [];
foreach ($centro->repositorioDeOpcoes()->ativas(Lista::SecoesConecta) as $secao) {
    if (isset($porSecao[(int) $secao->id])) {
        $secoes[] = ['nome' => $secao->nome, 'noticias' => $porSecao[(int) $secao->id]];
        unset($porSecao[(int) $secao->id]);
    }
}
// Notícia sem seção, ou de seção desativada, ainda aparece, no fim.
if ($porSecao !== []) {
    $secoes[] = ['nome' => Text::_('TPL_CENTRO_EDICAO_OUTRAS'), 'noticias' => array_merge(...array_values($porSecao))];
}
$inteiras = array_map('intval', (array) ComponentHelper::getParams('com_centro')->get('secoes_texto_inteiro', []));
$edicao = $edicoes->edicao((int) $item->id);
$anterior = $edicao === null ? null : $edicoes->anterior($edicao);
$logo = (string) Factory::getApplication()->getTemplate(true)->params->get('logo', '');
$banner = Noticia::fotos($item, [])[0] ?? null;
?>
<article class="centro-edicao">
    <header class="conecta__topo">
        <?php if ($logo !== '') : ?>
            <img class="conecta__logo" src="<?php echo $this->escape(HTMLHelper::_('cleanImageURL', $logo)->url); ?>"
                alt="<?php echo $this->escape((string) Factory::getApplication()->get('sitename')); ?>">
        <?php endif; ?>
        <?php if ($banner !== null) : ?>
            <img class="conecta__banner" alt="<?php echo $this->escape($banner['descricao']); ?>"
                src="<?php echo $this->escape(HTMLHelper::_('cleanImageURL', $banner['foto'])->url); ?>">
        <?php else : ?>
            <?php // Edição sem banner: a imagem padrão do tema (achado 87). ?>
            <img class="conecta__banner" alt=""
                src="<?php echo Uri::root(true); ?>/media/templates/site/centro/images/conecta-padrao.svg">
        <?php endif; ?>
        <h1 class="conecta__nome"><?php echo Text::_('TPL_CENTRO_CONECTA_NOME'); ?></h1>
        <p class="conecta__lema"><?php echo Text::_('TPL_CENTRO_CONECTA_LEMA'); ?><br>
            <?php echo $this->escape($edicao === null ? '' : EdicoesDaConecta::rotulo($edicao)); ?></p>
    </header>
    <?php if (trim(strip_tags((string) $item->text)) !== '') : ?>
        <div class="centro-noticia__texto mt-3"><?php echo $item->text; ?></div>
    <?php endif; ?>
    <?php if ($secoes === []) : ?>
        <p class="mt-3"><?php echo Text::_('TPL_CENTRO_EDICAO_VAZIA'); ?></p>
    <?php endif; ?>
    <?php foreach ($secoes as $secao) : ?>
        <h2 class="conecta__secao"><?php echo $this->escape($secao['nome']); ?></h2>
        <?php foreach ($secao['noticias'] as $noticia) : ?>
            <?php $daNoticia = $extras[(int) $noticia->id]; ?>
            <?php echo LayoutHelper::render('centro.noticia_da_edicao', [
                'noticia' => $noticia,
                'extras' => $daNoticia,
                'inteira' => in_array($daNoticia['secao'], $inteiras, true),
            ]); ?>
        <?php endforeach; ?>
    <?php endforeach; ?>
    <div class="d-flex gap-2 mt-3">
        <?php if ($anterior !== null) : ?>
            <a class="btn btn-outline-primary flex-fill" href="<?php echo Noticia::link($anterior); ?>">
                <?php echo Text::_('TPL_CENTRO_EDICAO_ANTERIOR'); ?></a>
        <?php endif; ?>
        <a class="btn btn-outline-primary flex-fill" href="<?php echo Noticia::linkDaConecta(); ?>">
            <?php echo Text::_('TPL_CENTRO_EDICAO_TODAS'); ?></a>
    </div>
</article>
