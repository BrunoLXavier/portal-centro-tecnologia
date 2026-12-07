<?php

/**
 * Site em manutenção (modo "site fora do ar" da configuração global; mockup 2026-12-07-pagina-de-erro): logo sobre o
 * fundo escuro, o aviso e o login de quem pode ver o site fora do ar. A mensagem configurada no Joomla, quando há,
 * substitui o texto padrão; "ocultar" a tira.
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

$app = Factory::getApplication();
$exibir = (int) $app->get('display_offline_message', 1);
$propria = trim((string) $app->get('offline_message', ''));
$mensagem = match (true) {
    $exibir === 0 => '',
    $exibir === 1 && $propria !== '' => $propria,
    default => htmlspecialchars(Text::_('TPL_CENTRO_FORA_INTRO')),
};
$logo = (string) $this->params->get('logo', '');
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$favicon = (string) $this->params->get('favicon', '');
if ($favicon !== '') {
    $this->addHeadLink(HTMLHelper::_('cleanImageURL', $favicon)->url, 'icon', 'rel');
}
$this->getWebAssetManager()->useStyle('template.centro');
$this->setTitle(Text::_('TPL_CENTRO_FORA_ROTULO'));
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>">
<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>
<body class="fora">
    <main class="fora__conteudo">
        <?php if ($logo !== '') : ?>
            <img class="fora__logo" src="<?php echo htmlspecialchars(HTMLHelper::_('cleanImageURL', $logo)->url); ?>"
                alt="<?php echo htmlspecialchars((string) $this->params->get('logo_alt', '')); ?>">
        <?php endif; ?>
        <div class="fora__cartao">
            <p class="erro__codigo"><?php echo Text::_('TPL_CENTRO_FORA_ROTULO'); ?></p>
            <h1><?php echo Text::_('TPL_CENTRO_FORA_TITULO'); ?></h1>
            <?php if ($mensagem !== '') : ?>
                <?php // A mensagem configurada é HTML do Joomla (aceita <br>), como no tema padrão. ?>
                <p class="lead"><?php echo $mensagem; ?></p>
            <?php endif; ?>
            <jdoc:include type="message" />
            <form class="fora__form" action="<?php echo Route::_('index.php', true); ?>" method="post">
                <p class="fora__titulo"><?php echo Text::_('TPL_CENTRO_FORA_ENTRAR'); ?></p>
                <label for="fora-usuario"><?php echo Text::_('JGLOBAL_USERNAME'); ?></label>
                <input class="form-control" id="fora-usuario" name="username" type="text" autocomplete="username"
                    required>
                <label for="fora-senha"><?php echo Text::_('JGLOBAL_PASSWORD'); ?></label>
                <input class="form-control" id="fora-senha" name="password" type="password"
                    autocomplete="current-password" required>
                <button class="btn btn-primary" type="submit"><?php echo Text::_('JLOGIN'); ?></button>
                <input type="hidden" name="option" value="com_users">
                <input type="hidden" name="task" value="user.login">
                <input type="hidden" name="return" value="<?php echo base64_encode(Uri::base()); ?>">
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        </div>
    </main>
</body>
</html>
