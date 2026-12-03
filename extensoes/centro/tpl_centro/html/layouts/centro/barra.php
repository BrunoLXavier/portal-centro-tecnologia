<?php

/**
 * Barra superior escura das telas internas, que leva de volta ao início (especificação, 7.8).
 * Com senha provisória, o site só deixa trocar a senha ou sair (tela 19). Quem entrou vê ali o "Relatar achado"
 * (telas 14 e 20).
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

$senhaProvisoria = (bool) Factory::getApplication()->getIdentity()?->requireReset;
?>
<header class="barra">
    <div class="barra__conteudo">
        <span class="barra__nome"><?php echo Text::_('TPL_CENTRO_SITE'); ?></span>
        <?php // Lugar do botão "Relatar achado" do plg_system_achados; sem login, fica vazio. ?>
        <span class="barra__achados" data-achados-lugar></span>
        <?php if ($senhaProvisoria) : ?>
            <form action="<?php echo Route::_('index.php?option=com_users&task=user.logout'); ?>" method="post">
                <button type="submit" class="barra__link"><?php echo Text::_('TPL_CENTRO_SAIR'); ?></button>
                <?php echo HTMLHelper::_('form.token'); ?>
            </form>
        <?php else : ?>
            <a class="barra__link" href="<?php echo Uri::root(); ?>"><?php echo Text::_('TPL_CENTRO_INICIO'); ?></a>
        <?php endif; ?>
    </div>
</header>
