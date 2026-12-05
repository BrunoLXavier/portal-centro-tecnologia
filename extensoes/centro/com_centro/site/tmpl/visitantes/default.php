<?php

/**
 * "Corrigir visitantes" (RN-100, tela 4 do mockup da fase 4). Sem liberação: número do pedido e código. Liberado:
 * o bloco Visitantes do pedido, que é o mesmo arquivo da visita e do evento.
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Visitantes\HtmlView $this */
?>
<div class="centro-pedido centro-corrigir">
    <h1><?php echo Text::_('COM_CENTRO_CORRIGIR_TITULO'); ?></h1>
    <?php if (!$this->liberado) : ?>
        <p class="centro-pedido__prazo"><?php echo Text::_('COM_CENTRO_CORRIGIR_COMO'); ?></p>
        <form action="<?php echo Route::_('index.php?option=com_centro&task=visitantes.abrir'); ?>" method="post">
            <div class="control-group">
                <label for="corrigir-numero"><?php echo Text::_('COM_CENTRO_CORRIGIR_NUMERO'); ?> *</label>
                <input class="form-control" type="number" min="1" id="corrigir-numero" name="numero" required
                    value="<?php echo $this->numero > 0 ? $this->numero : ''; ?>">
            </div>
            <div class="control-group">
                <label for="corrigir-codigo"><?php echo Text::_('COM_CENTRO_CORRIGIR_CODIGO'); ?> *</label>
                <input class="form-control" id="corrigir-codigo" name="codigo" required maxlength="9"
                    autocomplete="off" autocapitalize="characters">
            </div>
            <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CENTRO_CORRIGIR_ABRIR'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    <?php else : ?>
        <p class="centro-pedido__prazo"><?php echo Text::sprintf('COM_CENTRO_CORRIGIR_DO_PEDIDO', $this->numero); ?></p>
        <form action="<?php echo Route::_('index.php?option=com_centro&task=visitantes.salvar'); ?>" method="post"
            class="form-validate" novalidate>
            <?php include JPATH_COMPONENT . '/tmpl/pedido/default_visitantes.php'; ?>
            <input type="hidden" name="numero" value="<?php echo $this->numero; ?>">
            <button type="submit" class="btn btn-primary w-100">
                <?php echo Text::_('COM_CENTRO_CORRIGIR_SALVAR'); ?></button>
            <?php echo HTMLHelper::_('form.token'); ?>
        </form>
    <?php endif; ?>
</div>
