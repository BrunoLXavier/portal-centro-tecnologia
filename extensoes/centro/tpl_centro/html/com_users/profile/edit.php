<?php

/**
 * Tela 19: com senha provisória (recurso nativo "exigir troca de senha"), o perfil mostra só a senha nova.
 * Os demais campos seguem ocultos no formulário, para o salvar nativo manter os valores e passar na validação.
 * Fora disso, vale a tela nativa.
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Users\Site\View\Profile\HtmlView $this */

if (!Factory::getApplication()->getIdentity()?->requireReset) {
    require JPATH_SITE . '/components/com_users/tmpl/profile/edit.php';

    return;
}

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$senhas = ['password1', 'password2'];
?>
<div class="centro-conta">
    <h1><?php echo Text::_('TPL_CENTRO_TROCAR_TITULO'); ?></h1>
    <div class="card card-body centro-conta__aviso"><?php echo Text::_('TPL_CENTRO_TROCAR_AVISO'); ?></div>
    <form id="member-profile" action="<?php echo Route::_('index.php'); ?>" method="post" class="form-validate">
        <?php foreach ($this->form->getFieldsets() as $grupo => $conjunto) : ?>
            <?php foreach ($this->form->getFieldset($grupo) as $campo) : ?>
                <?php if (in_array($campo->fieldname, $senhas, true)) : ?>
                    <?php echo $campo->renderField(); ?>
                <?php else : ?>
                    <div hidden><?php echo $campo->input; ?></div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary w-100 mt-2 validate" name="task" value="profile.save">
            <?php echo Text::_('TPL_CENTRO_TROCAR_BOTAO'); ?></button>
        <input type="hidden" name="option" value="com_users">
        <?php echo $this->form->renderControlFields(); ?>
    </form>
</div>
