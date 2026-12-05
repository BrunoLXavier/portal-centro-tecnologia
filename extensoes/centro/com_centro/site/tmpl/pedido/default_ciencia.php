<?php

/**
 * "Antes de enviar" (tela 6 do mockup dos formulários, RN-48): o aviso a mais quando o início fica antes do prazo,
 * sem impedir o envio, e a ciência obrigatória. Também a armadilha para robôs (RN-23).
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$perto = $this->diasAteInicio !== null && $this->diasAteInicio >= 0 && $this->diasAteInicio < $this->prazoDias;
?>
<h2><?php echo Text::_('COM_CENTRO_PEDIDO_ANTES_DE_ENVIAR'); ?></h2>
<p class="centro-pedido__prazo" data-prazo-perto="<?php echo $this->prazoDias; ?>" aria-live="polite"
    <?php echo $perto ? '' : 'hidden'; ?>><?php echo $perto
        ? Text::sprintf('COM_CENTRO_PEDIDO_PRAZO_PERTO', $this->diasAteInicio, $this->prazoDias) : ''; ?></p>
<div class="form-check">
    <input class="form-check-input" type="checkbox" name="jform[ciente]" id="jform_ciente" value="1" required
        <?php echo $this->tela->valor('ciente') === '1' ? 'checked' : ''; ?>>
    <label class="form-check-label" for="jform_ciente"><?php
        echo $this->desenho->rotulo('ciente', 'COM_CENTRO_PEDIDO_CIENTE'); ?> *</label>
    <?php echo $this->tela->erro('ciente'); ?>
</div>

<?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
<div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
    <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
    <input type="text" name="jform[site_web]" id="jform_site_web" value="" tabindex="-1" autocomplete="off">
</div>
