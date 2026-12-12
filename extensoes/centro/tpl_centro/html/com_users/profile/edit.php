<?php

/**
 * Editar "Minha conta" (tela 30, chamado 26, RN-95, RN-144): só nome, e-mail, unidade, coordenação, cargo e senha
 * nova. Com senha provisória (tela 19, recurso nativo "exigir troca de senha"), só a senha nova. Os demais campos
 * seguem ocultos no formulário, para o salvar nativo manter os valores e passar na validação. Quem entra pela
 * Microsoft (RN-177) não edita nome nem e-mail, que vêm da conta da Firjan, e não tem senha do site.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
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
        'telefone' => 'TPL_CENTRO_CONTA_TELEFONE',
        'unidade' => 'TPL_CENTRO_CONTA_UNIDADE',
        'unidade-outra' => 'TPL_CENTRO_CONTA_UNIDADE_QUAL',
        'coordenacao' => 'TPL_CENTRO_CONTA_COORDENACAO',
        'cargo' => 'TPL_CENTRO_CONTA_CARGO',
        'password1' => 'TPL_CENTRO_CONTA_SENHA_NOVA',
        'password2' => 'TPL_CENTRO_CONTA_SENHA_REPETIR',
    ];
$ajudas = ['telefone' => 'TPL_CENTRO_CONTA_TELEFONE_AJUDA'];
$daFirjan = CentroComponent::instancia()->contas()->contas()->ligada((int) $this->data->id);
if ($daFirjan) {
    unset($rotulos['name'], $rotulos['email1'], $rotulos['password1'], $rotulos['password2']);
}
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
// PEN-004: nome e usuário saem cobertos na captura dos achados; o e-mail já sai pela regra automática.
foreach (['name', 'username'] as $pessoal) {
    $this->form->setFieldAttribute($pessoal, 'data-captura', 'ocultar');
}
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
    <?php if ($daFirjan) : ?>
        <p class="form-text"><?php echo Text::_('TPL_CENTRO_CONTA_DA_FIRJAN'); ?></p>
    <?php endif; ?>
    <form id="member-profile" action="<?php echo Route::_('index.php'); ?>" method="post" class="form-validate">
        <?php foreach ($rotulos as $nome => $rotulo) : ?>
            <?php if (isset($visiveis[$nome])) : ?>
                <?php // RN-95: "Qual unidade?" só com "Outra"; RN-144: a coordenação só com unidade da lista. ?>
                <?php $marca = ['unidade-outra' => ' data-unidade-outra', 'coordenacao' => ' data-coordenacao']; ?>
                <div class="mb-3"<?php echo $marca[$nome] ?? ''; ?>>
                    <label class="form-label" for="<?php echo $visiveis[$nome]->id; ?>">
                        <?php echo Text::_($rotulo); ?></label>
                    <?php echo $visiveis[$nome]->input; ?>
                    <?php // RN-145: a explicação de cargo e coordenação do gestor; PEN-010: a ajuda do telefone. ?>
                    <?php $ajuda = (string) $visiveis[$nome]->description ?: ($ajudas[$nome] ?? ''); ?>
                    <?php if ($ajuda !== '') : ?>
                        <div class="form-text"><?php echo Text::_($ajuda); ?></div>
                    <?php endif; ?>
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
