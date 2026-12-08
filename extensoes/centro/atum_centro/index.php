<?php

/**
 * Página do painel no visual do site (RN-189, RN-190, RF-79, ADR 0015). Cópia adaptada do index.php do Atum 6.2.2
 * (administrator/templates/atum/index.php): a mesma preparação de cores, modo escuro e acessibilidade, com a barra do
 * site no lugar do cabeçalho do Joomla, a faixa de trama e o título dentro do conteúdo, abaixo da barra de ações.
 * Ao atualizar o Joomla, compare com o arquivo do Atum novo (docs/producao.md).
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

$app   = Factory::getApplication();
$input = $app->getInput();
$wa    = $this->getWebAssetManager();

$option       = $input->get('option', '');
$view         = $input->get('view', '');
$layout       = $input->get('layout', 'default');
$task         = $input->get('task', 'display');
$cpanel       = $option === 'com_cpanel' || ($option === 'com_admin' && $view === 'help');
$hiddenMenu   = $input->get('hidemainmenu');
// RN-191: sem "Recolher menu", o menu fica sempre aberto; o estado recolhido gravado antes não vale mais.
$sidebarState = '';
$usuario      = $app->getIdentity();

$this->addHeadLink(HTMLHelper::_('image', 'joomla-favicon.svg', '', [], true, 1), 'icon', 'rel', [
    'type' => 'image/svg+xml',
]);
$this->addHeadLink(HTMLHelper::_('image', 'favicon.ico', '', [], true, 1), 'alternate icon', 'rel', [
    'type' => 'image/vnd.microsoft.icon',
]);
$this->addHeadLink(HTMLHelper::_('image', 'joomla-favicon-pinned.svg', '', [], true, 1), 'mask-icon', 'rel', [
    'color' => '#000',
]);

// As cores do Atum vêm das opções do estilo; o user.css as troca pelas do site com :root:root (RN-194).
preg_match(
    '#^hsla?\(([0-9]+)[\D]+([0-9]+)[\D]+([0-9]+)[\D]+([0-9](?:.\d+)?)?\)$#i',
    $this->params->get('hue', 'hsl(214, 63%, 20%)'),
    $matches
);
$linkColor = $this->params->get('link-color', '#2a69b8');
[$r, $g, $b] = sscanf($linkColor, '#%02x%02x%02x');
$linkColorDark = $this->params->get('link-color-dark', '#6fbfdb');
[$rd, $gd, $bd] = sscanf($linkColorDark, '#%02x%02x%02x');
$clarear = static fn (int $cor): int => (int) min(max(0, $cor + $cor * 10 / 100), 255);
$linkColorDarkHvr = sprintf('%d, %d, %d', $clarear($rd), $clarear($gd), $clarear($bd));

$wa->usePreset('template.atum.' . ($this->direction === 'rtl' ? 'rtl' : 'ltr'))
    ->useStyle('template.active.language')
    ->useStyle('template.user')
    ->addInlineStyle(':root {
		--hue: ' . $matches[1] . ';
		--template-bg-light: ' . $this->params->get('bg-light', '#f0f4fb') . ';
		--template-text-dark: ' . $this->params->get('text-dark', '#495057') . ';
		--template-text-light: ' . $this->params->get('text-light', '#ffffff') . ';
		--link-color: ' . $linkColor . ';
		--link-color-rgb: ' . $r . ',' . $g . ',' . $b . ';
		--template-special-color: ' . $this->params->get('special-color', '#001B4C') . ';
	}')
    ->addInlineStyle(':root[data-color-scheme="dark"] {
		--link-color: ' . $linkColorDark . ';
		--link-color-rgb: ' . $rd . ',' . $gd . ',' . $bd . ';
		--link-color-rgb-hvr: ' . $linkColorDarkHvr . ';
		--template-special-color: #6fbfdb;
	}');

// As peças, a moldura e as telas do Centro (RN-192), depois do CSS do Atum e do user.css.
foreach (['pecas', 'moldura', 'telas'] as $parte) {
    $wa->registerAndUseStyle('centro.' . $parte, 'centro-' . $parte . '.css', ['version' => 'auto'], [], [
        'template.user',
    ]);
}

$wa->registerStyle('template.active', '', [], [], ['template.atum.' . ($this->direction === 'rtl' ? 'rtl' : 'ltr')]);
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');

$monochrome    = (bool) $this->params->get('monochrome');
$colorScheme   = $this->params->get('colorScheme', 'os');
$themeModeAttr = '';
if ($colorScheme) {
    $themeModes = [
        'os'    => ' data-color-scheme-os',
        'light' => ' data-bs-theme="light" data-color-scheme="light"',
        'dark'  => ' data-bs-theme="dark" data-color-scheme="dark"',
    ];
    $userColorScheme = $input->cookie->get('userColorScheme', '');
    if ($userColorScheme && !empty($themeModes[$userColorScheme])) {
        $themeModeAttr = $themeModes[$userColorScheme];
    } else {
        $colorScheme   = $usuario->getParam('colorScheme', $colorScheme);
        $osColorScheme = $colorScheme === 'os' ? $input->cookie->get('osColorScheme', '') : '';
        $themeModeAttr = ($themeModes[$colorScheme] ?? '') . ($themeModes[$osColorScheme] ?? '');
    }
}

$a11yClasses = array_filter([
    $usuario->getParam('a11y_font', '') ? 'a11y_font' : null,
    ($usuario->getParam('a11y_mono', '') || $monochrome) ? 'monochrome' : null,
    $usuario->getParam('a11y_contrast', '') ? 'a11y_contrast' : null,
    $usuario->getParam('a11y_highlight', '') ? 'a11y_highlight' : null,
]);

Text::script('TPL_ATUM_MORE_ELEMENTS');

require __DIR__ . '/favicon.php';

// Módulos de status que a administração republicar continuam na barra (RN-189 só os despublica).
$statusModules = LayoutHelper::render('status', ['modules' => 'status']);
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>" dir="<?php echo $this->direction; ?>"<?php
    echo $a11yClasses ? ' class="' . implode(' ', $a11yClasses) . '"' : ''; ?><?php echo $themeModeAttr; ?>>
<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>

<body class="admin centro-painel <?php echo $option . ' view-' . $view . ' layout-' . $layout
    . ($task ? ' task-' . $task : ''); ?>">
<noscript>
    <div class="alert alert-danger" role="alert">
        <?php echo Text::_('JGLOBAL_WARNJAVASCRIPT'); ?>
    </div>
</noscript>

<jdoc:include type="modules" name="customtop" style="none" />

<?php echo LayoutHelper::render('centro.barra-do-painel', [
    'params'     => $this->params,
    'semSaida'   => (bool) $hiddenMenu,
    'comMenu'    => !$hiddenMenu,
    'status'     => $statusModules,
]); ?>
<div class="centro-trama" aria-hidden="true"></div>

<div id="wrapper" class="d-flex wrapper<?php echo $hiddenMenu ? '0' : ''; ?> <?php echo $sidebarState; ?>">
    <?php if (!$hiddenMenu) : ?>
        <?php HTMLHelper::_('bootstrap.collapse', '.toggler-burger'); ?>
        <div id="sidebar-wrapper" class="sidebar-wrapper sidebar-menu">
            <div id="sidebarmenu" class="sidebar-sticky">
                <div class="sidebar-toggle item item-level-1">
                    <a id="menu-collapse" href="#" aria-label="<?php echo Text::_('JTOGGLE_SIDEBAR_MENU'); ?>">
                        <span id="menu-collapse-icon" class="<?php echo $sidebarState === 'closed'
                            ? 'icon-toggle-on' : 'icon-toggle-off'; ?> icon-fw" aria-hidden="true"></span>
                        <span class="sidebar-item-title"><?php echo Text::_('JTOGGLE_SIDEBAR_MENU'); ?></span>
                    </a>
                </div>
                <jdoc:include type="modules" name="menu" style="none" />
            </div>
        </div>
    <?php endif; ?>

    <div class="container-fluid container-main">
        <?php if (!$cpanel) : ?>
            <?php HTMLHelper::_('bootstrap.collapse', '.toggler-toolbar'); ?>
            <button class="navbar-toggler toggler-toolbar toggler-burger collapsed" type="button"
                data-bs-toggle="collapse" data-bs-target="#subhead-container" aria-controls="subhead-container"
                aria-expanded="false" aria-label="<?php echo Text::_('TPL_ATUM_TOOLBAR'); ?>">
                <span class="toggler-toolbar-icon"></span>
            </button>
            <div id="subhead-container" class="subhead mb-3">
                <div class="row">
                    <div class="col-md-12">
                        <jdoc:include type="modules" name="toolbar" style="none" />
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <section id="content" class="content">
            <?php // RN-190: o título da tela, com o losango, no conteúdo e abaixo da barra de ações. ?>
            <div class="centro-titulo"><jdoc:include type="modules" name="title" /></div>
            <jdoc:include type="modules" name="top" style="html5" />
            <div class="row">
                <div class="col-md-12">
                    <main>
                        <jdoc:include type="message" />
                        <jdoc:include type="component" />
                    </main>
                </div>
                <?php if ($this->countModules('bottom')) : ?>
                    <jdoc:include type="modules" name="bottom" style="html5" />
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>
<jdoc:include type="modules" name="debug" style="none" />
</body>
</html>
