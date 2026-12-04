<?php

/**
 * Editar "Minha conta" (tela 30, chamado 26, RN-95): só nome, e-mail, cargo, unidade e senha nova. Com senha
 * provisória (tela 19, recurso nativo "exigir troca de senha"), só a senha nova. Os demais campos seguem ocultos no formulário, para o
 * salvar nativo manter os valores e passar na validação.
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Users\Site\View\Profile\HtmlView $this */

$perfil = Route::_('index.php?option=com_users&view=profile');
$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$trocaObrigatoria = (bool) Factory::getApplication()->getIdentity()?->requireReset;
$rotulos = $trocaObrigatoria
    ? ['password1' => 'TPL_CENTRO_CONTA_SENHA', 'password2' => 'TPL_CENTRO_CONTA_SENHA_REPETIR']
    : [
        'name' => 'TPL_CENTRO_CONTA_NOME',
        'email1' => 'TPL_CENTRO_CONTA_EMAIL',
        'cargo' => 'TPL_CENTRO_CONTA_CARGO',
        'unidade' => 'TPL_CENTRO_CONTA_UNIDADE',
        'unidade-outra' => 'TPL_CENTRO_CONTA_UNIDADE_QUAL',
        'password1' => 'TPL_CENTRO_CONTA_SENHA_NOVA',
        'password2' => 'TPL_CENTRO_CONTA_SENHA_REPETIR',
    ];
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const lista = document.querySelector('[name="jform[com_fields][unidade]"]');
    const bloco = document.querySelector('[data-unidade-outra]');
    if (!lista || !bloco) return;
    const mostrar = () => { bloco.hidden = lista.value !== 'outra'; };
    lista.addEventListener('change', mostrar);
    mostrar();
});
JS);
$visiveis = [];
$ocultos = [];
foreach ($this->form->getFieldsets() as $grupo => $conjunto) {
    foreach ($this->form->getFieldset($grupo) as $campo) {
        if (isset($rotulos[$campo->fieldname])) {
            $visiveis[$campo->fieldname] = $campo;
        } else {
            $ocultos[] = $campo;
        }
    }
}
?>
<div class="centro-conta">
    <h1><?php echo Text::_($trocaObrigatoria ? 'TPL_CENTRO_TROCAR_TITULO' : 'TPL_CENTRO_CONTA_EDITAR_TITULO'); ?></h1>
    <?php if ($trocaObrigatoria) : ?>
        <div class="card card-body centro-conta__aviso"><?php echo Text::_('TPL_CENTRO_TROCAR_AVISO'); ?></div>
    <?php endif; ?>
    <form id="member-profile" action="<?php echo Route::_('index.php'); ?>" method="post" class="form-validate">
        <?php foreach ($rotulos as $nome => $rotulo) : ?>
            <?php if (isset($visiveis[$nome])) : ?>
                <?php // RN-95: "Qual unidade?" só com "Outra", pelo script abaixo. ?>
                <div class="mb-3"<?php echo $nome === 'unidade-outra' ? ' data-unidade-outra' : ''; ?>>
                    <label class="form-label" for="<?php echo $visiveis[$nome]->id; ?>">
                        <?php echo Text::_($rotulo); ?></label>
                    <?php echo $visiveis[$nome]->input; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php foreach ($ocultos as $campo) : ?>
            <div hidden><?php echo $campo->input; ?></div>
        <?php endforeach; ?>
        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill validate" name="task" value="profile.save">
                <?php echo Text::_($trocaObrigatoria ? 'TPL_CENTRO_TROCAR_BOTAO' : 'TPL_CENTRO_CONTA_SALVAR'); ?>
            </button>
            <?php if (!$trocaObrigatoria) : ?>
                <a class="btn btn-outline-primary" href="<?php echo $perfil; ?>">
                    <?php echo Text::_('TPL_CENTRO_CONTA_CANCELAR'); ?></a>
            <?php endif; ?>
        </div>
        <input type="hidden" name="option" value="com_users">
        <?php echo $this->form->renderControlFields(); ?>
    </form>
</div>
