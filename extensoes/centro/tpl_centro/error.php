<?php

/**
 * Tela 20: páginas de erro (mockup 2026-12-07-pagina-de-erro). O código em destaque, título e texto do código (400,
 * 403, 404, 500 e 503; os outros usam o texto comum), "Voltar ao início" e os cartões "Por onde seguir".
 * "Relatar achado", só para quem entrou, vem do plg_system_achados, na barra.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\BlocosDaInicial;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\ErrorDocument $this */

$codigo = (int) $this->error->getCode();
$conhecido = in_array($codigo, [400, 403, 404, 500, 503], true);
$titulo = Text::_($conhecido ? 'TPL_CENTRO_ERRO_' . $codigo . '_TITULO' : 'TPL_CENTRO_ERRO_TITULO');
$intro = $conhecido
    ? Text::_('TPL_CENTRO_ERRO_' . $codigo . '_INTRO')
    : Text::sprintf('TPL_CENTRO_ERRO_INTRO', $codigo);

// O 400 volta à página de onde a pessoa veio, se ela é do site; 500, 503 e os outros códigos tentam de novo.
$anterior = (string) Factory::getApplication()->getInput()->server->getString('HTTP_REFERER', '');
$acao = match (true) {
    $codigo === 400 => $anterior !== '' && Uri::isInternal($anterior)
        ? ['TPL_CENTRO_ERRO_ANTERIOR', $anterior] : null,
    !in_array($codigo, [403, 404], true) => ['TPL_CENTRO_ERRO_DE_NOVO', Uri::getInstance()->toString()],
    default => null,
};

// Agenda e Contatos descem até o bloco da página inicial, quando ele está no menu (RN-142).
$ancoras = ComponentHelper::isEnabled('com_centro') ? array_column(BlocosDaInicial::doMenu(), 'ancora') : [];
$bloco = static fn (string $ancora): string => Uri::root() . (in_array($ancora, $ancoras, true) ? '#' . $ancora : '');
$caminhos = [
    'AGENDA' => $bloco('agenda'),
    'NOTICIAS' => Noticia::linkDeTodas(),
    'CONECTA' => Noticia::linkDaConecta(),
    'PEDIDOS' => Route::_('index.php?option=com_centro&view=pedidos'),
    'CONTATOS' => $bloco('contatos'),
];

$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$favicon = (string) $this->params->get('favicon', '');
if ($favicon !== '') {
    $this->addHeadLink(HTMLHelper::_('cleanImageURL', $favicon)->url, 'icon', 'rel');
}
$this->getWebAssetManager()->useStyle('template.centro')->useScript('template.centro.ourela');
$this->setTitle($titulo);
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>">
<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>
<body class="pagina-interna">
    <a class="pular" href="#conteudo"><?php echo Text::_('TPL_CENTRO_PULAR'); ?></a>
    <?php // Sem página atual no menu: o erro não é nenhum bloco da página inicial. ?>
    <?php echo LayoutHelper::render('centro.barra', [
        'logo' => (string) $this->params->get('logo', ''),
        'logoAlt' => (string) $this->params->get('logo_alt', ''),
        'nome' => trim((string) $this->params->get('nome_do_site', '')) ?: Text::_('TPL_CENTRO_SITE'),
        'semAtual' => true,
    ]); ?>
    <main class="leitura" id="conteudo" tabindex="-1">
        <div class="leitura__coluna" data-ourela>
            <p class="erro__codigo"><?php echo Text::sprintf('TPL_CENTRO_ERRO_CODIGO', $codigo); ?></p>
            <h1><?php echo $titulo; ?></h1>
            <p class="lead"><?php echo $intro; ?></p>
            <div class="erro__acoes">
                <a class="btn btn-primary" href="<?php echo Uri::root(); ?>">
                    <?php echo Text::_('TPL_CENTRO_VOLTAR_INICIO'); ?></a>
                <?php if ($acao !== null) : ?>
                    <a class="btn btn-outline-primary" href="<?php echo htmlspecialchars($acao[1]); ?>">
                        <?php echo Text::_($acao[0]); ?></a>
                <?php endif; ?>
            </div>
            <h2><?php echo Text::_('TPL_CENTRO_POR_ONDE'); ?></h2>
            <div class="pedidos">
                <?php foreach ($caminhos as $chave => $endereco) : ?>
                    <a class="pedidos__cartao" href="<?php echo htmlspecialchars($endereco); ?>">
                        <b><?php echo Text::_('TPL_CENTRO_CAMINHO_' . $chave); ?></b>
                        <span><?php echo Text::_('TPL_CENTRO_CAMINHO_' . $chave . '_DESC'); ?></span></a>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</body>
</html>
