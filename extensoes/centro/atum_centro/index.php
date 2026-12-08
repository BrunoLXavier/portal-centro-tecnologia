<?php

/**
 * Página do painel no visual do site (RN-189, RN-190, RF-79, ADR 0015). Cópia adaptada do index.php do Atum 6.2.2
 * (administrator/templates/atum/index.php): a mesma preparação de cores, modo escuro e acessibilidade, com a barra do
 * site no lugar do cabeçalho do Joomla, a faixa de trama e o título dentro do conteúdo, abaixo da barra de ações.
 * Ao atualizar o Joomla, compare com o arquivo do Atum novo (docs/producao.md).
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

require __DIR__ . '/preparar.php';

/**
 * Variáveis que o preparar.php define (o phpstan não as acompanha pelo require).
 *
 * @var \Joomla\Input\Input $input
 * @var string $option
 * @var string $view
 * @var string $layout
 * @var string $task
 * @var string $themeModeAttr
 * @var array<int, string> $a11yClasses
 */

$cpanel       = $option === 'com_cpanel' || ($option === 'com_admin' && $view === 'help');
$hiddenMenu   = $input->get('hidemainmenu');
// RN-191: sem "Recolher menu", o menu fica sempre aberto; o estado recolhido gravado antes não vale mais.
$sidebarState = '';

Text::script('TPL_ATUM_MORE_ELEMENTS');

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
    'semLink'    => $cpanel,
]); ?>
<div class="centro-trama" aria-hidden="true"></div>

<div id="wrapper" class="d-flex wrapper<?php echo $hiddenMenu ? '0' : ''; ?> <?php echo $sidebarState; ?>">
    <?php if (!$hiddenMenu) : ?>
        <?php HTMLHelper::_('bootstrap.collapse', '.toggler-burger'); ?>
        <div id="sidebar-wrapper" class="sidebar-wrapper sidebar-menu">
            <div id="sidebarmenu" class="sidebar-sticky">
                <div class="sidebar-toggle item item-level-1">
                    <a id="menu-collapse" href="#" aria-label="<?php echo Text::_('JTOGGLE_SIDEBAR_MENU'); ?>">
                        <span id="menu-collapse-icon" class="icon-toggle-off icon-fw" aria-hidden="true"></span>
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
