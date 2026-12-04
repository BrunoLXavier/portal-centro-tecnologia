<?php

/** Tela 4: pedir visita (RF-12). Seleção para tudo, exceto nome e e-mail (RN-01). */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

// O fim só oferece horários depois do início (RN-13, chamado 19); o servidor confere de novo.
$this->getDocument()->getWebAssetManager()->useScript('form.validate')->addInlineScript(<<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const inicio = document.getElementById('jform_inicio');
    const fim = document.getElementById('jform_fim');
    if (!inicio || !fim) {
        return;
    }
    const ajustar = () => {
        [...fim.options].forEach((opcao) => {
            opcao.disabled = opcao.value !== '' && inicio.value !== '' && opcao.value <= inicio.value;
        });
        if (fim.selectedOptions[0]?.disabled) {
            fim.value = '';
        }
    };
    inicio.addEventListener('change', ajustar);
    ajustar();
});
JS);
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$campo = fn (string $nome): string => $this->form->renderField($nome) . $erro($nome);
?>
<div class="centro-pedido">
    <h1><?php echo Text::_('COM_CENTRO_PEDIDO_TITULO'); ?></h1>
    <p><?php echo Text::_('COM_CENTRO_PEDIDO_INTRO'); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=pedido.enviar'); ?>" method="post"
        id="centro-pedido" class="form-validate" novalidate>
        <h2><?php echo Text::_('COM_CENTRO_PEDIDO_A_VISITA'); ?></h2>
        <?php echo $campo('data'); ?>
        <div class="row">
            <div class="col-6"><?php echo $campo('inicio'); ?></div>
            <div class="col-6"><?php echo $campo('fim'); ?></div>
        </div>
        <?php echo $campo('organizacao_id') . $campo('organizacao_texto'); ?>
        <?php echo $campo('objetivo_id') . $campo('objetivo_texto'); ?>
        <?php echo $campo('sala_id'); ?>
        <?php if ($this->conflitos !== []) : ?>
            <div class="alert alert-warning" role="alert">
                <?php foreach ($this->conflitos as $visita) : ?>
                    <p class="mb-1"><?php echo $this->escape(Text::sprintf(
                        'COM_CENTRO_PEDIDO_CONFLITO',
                        $visita['sala'],
                        $visita['inicio'],
                        $visita['fim']
                    )); ?></p>
                <?php endforeach; ?>
                <p class="mb-2"><?php echo Text::_('COM_CENTRO_PEDIDO_CONFLITO_PODE_ENVIAR'); ?></p>
                <button type="submit" class="btn btn-warning" name="jform[enviar_mesmo_assim]" value="1">
                    <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR_MESMO_ASSIM'); ?></button>
            </div>
        <?php endif; ?>
        <?php echo $campo('unidade_id'); ?>

        <h2><?php echo Text::_('COM_CENTRO_PEDIDO_QUEM_PEDE'); ?></h2>
        <?php echo $campo('demandante') . $campo('cargo_id') . $campo('email'); ?>
        <p class="small"><?php echo Text::_('COM_CENTRO_PEDIDO_DADOS_SO_ADMINISTRACAO'); ?></p>

        <?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[site_web]" id="jform_site_web" value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill validate">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR'); ?></button>
            <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
                <?php echo Text::_('COM_CENTRO_PEDIDO_CANCELAR'); ?></a>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php if ($this->emailSetor !== '') : ?>
        <p class="small mt-3">
            <?php echo $this->escape(Text::sprintf('COM_CENTRO_PEDIDO_PREFERE_EMAIL', $this->emailSetor)); ?></p>
    <?php endif; ?>
</div>
