<?php

/**
 * Preparação comum ao index.php e ao login.php do atum_centro (ADR 0015), adaptada dos dois arquivos do Atum 6.2.2:
 * favicon, cores, CSS do Centro, modo escuro e classes de acessibilidade. Ao atualizar o Joomla, compare com os
 * arquivos do Atum novo (docs/producao.md).
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

$app   = Factory::getApplication();
$input = $app->getInput();
$wa    = $this->getWebAssetManager();

$option  = $input->get('option', '');
$view    = $input->get('view', '');
$layout  = $input->get('layout', 'default');
$task    = $input->get('task', 'display');
$usuario = $app->getIdentity();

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

require __DIR__ . '/favicon.php';
