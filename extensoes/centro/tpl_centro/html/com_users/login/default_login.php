<?php

/**
 * Tela 6: entrar. Sem cadastro aberto e sem recuperação por e-mail (RN-50, RN-51):
 * "Esqueci minha senha" leva à explicação da tela 18.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Users\Site\View\Login\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
?>
<div class="centro-conta">
    <h1><?php echo Text::_('TPL_CENTRO_ENTRAR_TITULO'); ?></h1>
    <p class="centro-conta__intro"><?php echo Text::_('TPL_CENTRO_ENTRAR_INTRO'); ?></p>
    <form action="<?php echo Route::_('index.php?task=user.login'); ?>" method="post" class="form-validate">
        <?php echo $this->form->renderFieldset('credentials'); ?>
        <button type="submit" class="btn btn-primary w-100 mt-2">
            <?php echo Text::_('TPL_CENTRO_ENTRAR_BOTAO'); ?></button>
        <?php echo $this->form->renderControlFields(); ?>
    </form>
    <p class="mt-3"><a href="<?php echo Route::_('index.php?option=com_users&view=reset'); ?>">
        <?php echo Text::_('TPL_CENTRO_ESQUECI'); ?></a></p>
    <div class="card card-body"><?php echo Text::_('TPL_CENTRO_SEM_CONTA'); ?></div>
</div>
