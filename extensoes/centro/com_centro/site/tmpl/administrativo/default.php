<?php

/**
 * "Pedido administrativo" (telas 1 a 4 do mockup da fase 5): o Solicitante (RN-55) com a Plataforma (RN-105), o tipo
 * com o texto breve (RN-106) e o caminho de cada tipo (RN-107), em default_<tipo>.php. Só o caminho escolhido fica
 * ativo; os outros vão desligados e não entram no envio.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\PedidoAdministrativo;
use Firjan\Component\Centro\Site\Helper\BlocoSolicitante;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$recursos = $this->getDocument()->getWebAssetManager()->useScript('form.validate');
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block">' . $this->escape($this->erros[$nome]) . '</div>' : '';
$solicitante = new BlocoSolicitante($this->dados, $this->erros, 'nome', 'COM_CENTRO_SITE_ADM_QUEM_VE');
$plataforma = $this->dados['plataforma_id'] ?? '';
$tipoAtual = $this->dados['tipo'] ?? '';
$desenho = $this->desenho->bloco('o_pedido');
$ajudaDaPlataforma = $desenho->ajuda('plataforma_id', '');
include __DIR__ . '/default_script.php';
?>
<div class="centro-pedido centro-administrativo">
    <h1><?php echo $this->desenho->textos()->linha('titulo', Text::_('COM_CENTRO_SITE_ADM_TITULO')); ?></h1>
    <p class="centro-pedido__prazo"><?php echo $this->desenho->textos()->corpo(
        'introducao',
        Text::_('COM_CENTRO_SITE_ADM_PARA_QUE'),
        'centro-pedido__prazo'
    ); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=administrativo.enviar'); ?>" method="post"
        id="centro-administrativo" class="form-validate" enctype="multipart/form-data" novalidate>
        <?php echo $solicitante->html(
            $this->unidades,
            $this->cargos,
            $recursos,
            $this->desenho->comum('solicitante')
        ); ?>
        <div class="control-group">
            <label for="jform_plataforma_id"><?php
                echo $desenho->rotulo('plataforma_id', 'COM_CENTRO_SITE_ADM_PLATAFORMA'); ?> *</label>
            <select class="form-select<?php echo isset($this->erros['plataforma_id']) ? ' is-invalid' : ''; ?>"
                id="jform_plataforma_id" name="jform[plataforma_id]" required>
                <option value=""><?php echo Text::_('COM_CENTRO_ESCOLHA'); ?></option>
                <?php foreach ($this->plataformas as $opcao) : ?>
                    <option value="<?php echo $opcao['valor']; ?>"<?php echo $opcao['valor'] === $plataforma
                        ? ' selected' : ''; ?>><?php echo $this->escape($opcao['texto']); ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($ajudaDaPlataforma !== '') : ?>
                <div class="form-text"><?php echo $ajudaDaPlataforma; ?></div>
            <?php endif; ?>
            <?php echo $erro('plataforma_id'); ?>
        </div>

        <h2><?php echo $this->desenho->tituloDoBloco('o_pedido', Text::_('COM_CENTRO_SITE_ADM_O_PEDIDO')); ?></h2>
        <?php echo $this->desenho->introducaoDoBloco('o_pedido'); ?><fieldset class="control-group">
            <legend class="fs-6"><?php echo $desenho->rotulo('tipo', 'COM_CENTRO_SITE_ADM_TIPO'); ?> *</legend>
            <?php foreach ($this->tipos as $tipo) : ?>
                <?php $id = 'jform_tipo_' . $tipo->value; ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="jform[tipo]" id="<?php echo $id; ?>"
                        value="<?php echo $tipo->value; ?>"<?php echo $tipoAtual === $tipo->value ? ' checked' : ''; ?>
                        aria-describedby="<?php echo $id; ?>-texto" required>
                    <label class="form-check-label" for="<?php echo $id; ?>">
                        <?php echo Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper($tipo->value)); ?></label>
                    <div class="form-text" id="<?php echo $id; ?>-texto">
                        <?php echo $this->escape($this->textos[$tipo->value] ?? ''); ?></div>
                </div>
            <?php endforeach; ?>
            <?php echo $erro('tipo'); ?>
        </fieldset>

        <?php foreach ($this->tipos as $tipo) : ?>
            <?php
            $ativo = $tipoAtual === $tipo->value;
            $nomeDoTipo = Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper($tipo->value));
            ?>
            <fieldset data-caminho="<?php echo $tipo->value; ?>"<?php echo $ativo ? '' : ' hidden disabled'; ?>>
                <legend class="h2"><?php echo $this->desenho->tituloDoBloco($tipo->value, $nomeDoTipo); ?></legend>
                <?php echo $this->desenho->introducaoDoBloco($tipo->value) . $this->loadTemplate($tipo->value); ?>
            </fieldset>
        <?php endforeach; ?>

        <?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[<?php echo PedidoAdministrativo::ARMADILHA; ?>]" id="jform_site_web"
                value="" tabindex="-1" autocomplete="off">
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
