<?php

/**
 * Tela 20: página não encontrada, com caminhos para a agenda, as notícias e as edições.
 * "Relatar achado", só para quem entrou, vem do plg_system_achados, na barra.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\ErrorDocument $this */

$codigo = (int) $this->error->getCode();
$naoEncontrada = $codigo === 404;
$caminhos = $naoEncontrada ? [
    'TPL_CENTRO_AGENDA' => Uri::root(),
    'TPL_CENTRO_NOTICIAS' => Noticia::linkDeTodas(),
    'TPL_CENTRO_EDICOES' => Noticia::linkDeTodas('edicoes'),
] : [];
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$favicon = (string) $this->params->get('favicon', '');
if ($favicon !== '') {
    $this->addHeadLink(HTMLHelper::_('cleanImageURL', $favicon)->url, 'icon', 'rel');
}
$this->getWebAssetManager()->useStyle('template.centro')->useScript('template.centro.ourela');
$this->setTitle(Text::_($naoEncontrada ? 'TPL_CENTRO_404_TITULO' : 'TPL_CENTRO_ERRO_TITULO'));
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>">
<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>
<body class="pagina-interna">
    <?php echo LayoutHelper::render('centro.barra', [
        'logo' => (string) $this->params->get('logo', ''),
        'logoAlt' => (string) $this->params->get('logo_alt', ''),
        'nome' => trim((string) $this->params->get('nome_do_site', '')) ?: Text::_('TPL_CENTRO_SITE'),
    ]); ?>
    <main class="leitura" id="conteudo">
        <div class="leitura__coluna" data-ourela>
            <?php if ($naoEncontrada) : ?>
                <h1><?php echo Text::_('TPL_CENTRO_404_TITULO'); ?></h1>
                <p><?php echo Text::_('TPL_CENTRO_404_INTRO'); ?></p>
                <h2><?php echo Text::_('TPL_CENTRO_POR_ONDE'); ?></h2>
                <?php foreach ($caminhos as $texto => $endereco) : ?>
                    <a class="btn btn-outline-primary w-100 mb-2 text-start"
                        href="<?php echo htmlspecialchars($endereco); ?>">
                        <?php echo Text::_($texto); ?></a>
                <?php endforeach; ?>
            <?php else : ?>
                <h1><?php echo Text::_('TPL_CENTRO_ERRO_TITULO'); ?></h1>
                <p><?php echo Text::sprintf('TPL_CENTRO_ERRO_INTRO', $codigo); ?></p>
            <?php endif; ?>
            <div class="mt-3">
                <a class="btn btn-primary" href="<?php echo Uri::root(); ?>">
                    <?php echo Text::_('TPL_CENTRO_VOLTAR_INICIO'); ?></a>
            </div>
        </div>
    </main>
</body>
</html>
