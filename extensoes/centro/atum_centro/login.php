<?php

/**
 * Entrada do painel no visual do site (RN-195, RF-79, ADR 0015). Cópia adaptada do login.php do Atum 6.2.2
 * (administrator/templates/atum/login.php): a barra do site sem "Minha área", o fundo azul-noite com a trama do palco,
 * o cartão com o formulário do mod_login e "← Voltar ao site" abaixo dele. A entrada continua por usuário e senha.
 * Ao atualizar o Joomla, compare com o arquivo do Atum novo (docs/producao.md).
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

require __DIR__ . '/preparar.php';

/**
 * Variáveis que o preparar.php define (o phpstan não as acompanha pelo require).
 *
 * @var string $option
 * @var string $view
 * @var string $layout
 * @var string $task
 * @var string $themeModeAttr
 * @var array<int, string> $a11yClasses
 */

Text::script('JGLOBAL_WARNCOOKIES');
HTMLHelper::_('bootstrap.dropdown');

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

<body class="admin centro-painel centro-entrada <?php echo $option . ' view-' . $view . ' layout-' . $layout
    . ($task ? ' task-' . $task : ''); ?>">
<noscript>
    <div class="alert alert-danger" role="alert">
        <?php echo Text::_('JGLOBAL_WARNJAVASCRIPT'); ?>
    </div>
</noscript>

<?php echo LayoutHelper::render('centro.barra-do-painel', [
    'params'   => $this->params,
    'semSaida' => true,
    'comMenu'  => false,
    'status'   => $statusModules,
]); ?>

<div id="wrapper" class="wrapper centro-entrada__fundo">
    <main id="content" class="centro-entrada__coluna">
        <div class="centro-entrada__cartao login">
            <h1><?php echo Text::_('TPL_ATUM_BACKEND_LOGIN'); ?></h1>
            <p class="centro-entrada__sub"><?php echo Text::_('TPL_ATUM_CENTRO_ENTRADA_SUB'); ?></p>
            <div class="login_message">
                <jdoc:include type="message" />
            </div>
            <jdoc:include type="component" />
        </div>
        <a class="centro-entrada__voltar" href="<?php echo htmlspecialchars(Uri::root(), ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo Text::_('TPL_ATUM_CENTRO_VOLTAR_SITE'); ?></a>
    </main>
</div>
<jdoc:include type="modules" name="debug" style="none" />
</body>
</html>
