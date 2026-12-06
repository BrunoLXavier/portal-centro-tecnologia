<?php

/**
 * "Antes de enviar" (tela 6 do mockup dos formulários, RN-48; RN-128): um cartão destacado com a faixa do prazo, o
 * aviso a mais quando o início fica antes do prazo, sem impedir o envio, e a ciência obrigatória. Também a armadilha
 * para robôs (RN-23).
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$perto = $this->diasAteInicio !== null && $this->diasAteInicio >= 0 && $this->diasAteInicio < $this->prazoDias;
$textos = $this->desenho->textos();
$modelo = $textos->modelo('faixa_prazo_perto');
$dataTexto = $modelo === null ? '' : ' data-texto="' . $this->escape($modelo) . '"';
$valores = ['dias_ate_inicio' => (string) $this->diasAteInicio, 'prazo_dias' => (string) $this->prazoDias];
?>
<h2><?php echo $this->desenho->tituloDoBloco('ciencia', Text::_('COM_CENTRO_PEDIDO_ANTES_DE_ENVIAR')); ?></h2>
<?php echo $this->desenho->introducaoDoBloco('ciencia'); ?><div class="escolha escolha--ciencia">
    <p class="centro-pedido__prazo"><?php echo $textos->corpo(
        'faixa_prazo',
        Text::sprintf($this::PRAZO, $this->prazoDias),
        'centro-pedido__prazo',
        ['prazo_dias' => (string) $this->prazoDias]
    ); ?></p>
    <p class="centro-pedido__prazo" data-prazo-perto="<?php echo $this->prazoDias; ?>"<?php echo $dataTexto; ?>
        aria-live="polite"<?php echo $perto ? '' : ' hidden'; ?>><?php echo $perto ? $textos->linha(
            'faixa_prazo_perto',
            Text::sprintf('COM_CENTRO_PEDIDO_PRAZO_PERTO', $this->diasAteInicio, $this->prazoDias),
            $valores
        ) : ''; ?></p>
    <label class="escolha__item">
        <input type="checkbox" name="jform[ciente]" id="jform_ciente" value="1" required
            <?php echo $this->tela->valor('ciente') === '1' ? 'checked' : ''; ?>>
        <span class="escolha__texto"><?php
            echo $this->desenho->rotulo('ciente', 'COM_CENTRO_PEDIDO_CIENTE'); ?> *</span>
    </label>
    <?php $ajudaCiente = $this->desenho->ajuda('ciente', ''); // RN-146: a ajuda da configuração, quando há. ?>
    <?php echo $ajudaCiente === '' ? '' : '<div class="form-text">' . $ajudaCiente . '</div>'; ?>
    <?php echo $this->tela->erro('ciente'); ?>
</div>

<?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
<div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
    <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
    <input type="text" name="jform[site_web]" id="jform_site_web" value="" tabindex="-1" autocomplete="off">
</div>
