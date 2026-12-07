<?php

/**
 * Tela 6: entrar. Sem cadastro aberto e sem recuperação por e-mail (RN-50, RN-51):
 * "Esqueci minha senha" leva à explicação da tela 18. Com a entrada pela Microsoft ligada (RN-173, ADR 0014),
 * "Entrar com a conta da Firjan" é a ação principal e usuário e senha ficam fechados, para quem não é da Firjan.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Users\Site\View\Login\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$microsoft = CentroComponent::instancia()->contas()->provedor()->configurado();
$tentouSenha = (string) (Factory::getApplication()->getUserState('users.login.form.data', [])['username'] ?? '') !== '';
?>
<div class="centro-conta">
    <h1><?php echo Text::_('TPL_CENTRO_ENTRAR_TITULO'); ?></h1>
    <p class="centro-conta__intro"><?php echo Text::_('TPL_CENTRO_ENTRAR_INTRO'); ?></p>
    <?php if ($microsoft) : ?>
        <a class="btn btn-primary w-100 centro-entrar__firjan"
            href="<?php echo Route::_('index.php?option=com_centro&task=microsoft.entrar'); ?>">
            <span class="centro-entrar__marca" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            <?php echo Text::_('TPL_CENTRO_ENTRAR_FIRJAN'); ?></a>
        <p class="form-text"><?php echo Text::_('TPL_CENTRO_ENTRAR_FIRJAN_DICA'); ?></p>
        <p class="centro-entrar__ou"><?php echo Text::_('TPL_CENTRO_ENTRAR_NAO_FIRJAN'); ?></p>
        <details class="card centro-entrar__senha"<?php echo $tentouSenha ? ' open' : ''; ?>>
            <summary class="card-body"><?php echo Text::_('TPL_CENTRO_ENTRAR_COM_SENHA'); ?></summary>
            <div class="card-body pt-0">
    <?php endif; ?>
    <form action="<?php echo Route::_('index.php?task=user.login'); ?>" method="post" class="form-validate">
        <?php echo $this->form->renderFieldset('credentials'); ?>
        <button type="submit" class="btn <?php echo $microsoft ? 'btn-outline-primary' : 'btn-primary'; ?> w-100 mt-2">
            <?php echo Text::_($microsoft ? 'TPL_CENTRO_ENTRAR_COM_SENHA' : 'TPL_CENTRO_ENTRAR_BOTAO'); ?></button>
        <?php echo $this->form->renderControlFields(); ?>
    </form>
    <p class="mt-3"><a href="<?php echo Route::_('index.php?option=com_users&view=reset'); ?>">
        <?php echo Text::_('TPL_CENTRO_ESQUECI'); ?></a></p>
    <?php if ($microsoft) : ?>
                <p class="form-text mb-0"><?php echo Text::_('TPL_CENTRO_SEM_CONTA_FORA'); ?></p>
            </div>
        </details>
    <?php else : ?>
        <div class="card card-body"><?php echo Text::_('TPL_CENTRO_SEM_CONTA'); ?></div>
    <?php endif; ?>
</div>
