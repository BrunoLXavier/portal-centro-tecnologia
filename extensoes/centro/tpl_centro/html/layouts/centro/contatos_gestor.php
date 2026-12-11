<?php

/** Um gestor dos cartões de Contatos (RN-43): incluído pelo contatos.php, dentro ou fora da coordenação. */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador $coordenador */
?>
<div class="predio__coordenador">
    <span data-captura="ocultar"><?php echo htmlspecialchars($coordenador->nome); ?></span><br>
    <?php // RN-145: Coordenador ou Gerente, da ficha do gestor. ?>
    <?php $cargo = 'TPL_CENTRO_PREDIO_CARGO_' . strtoupper($coordenador->cargo->value); ?>
    <span class="small"><?php echo Text::_($cargo); ?></span><br>
    <a href="mailto:<?php echo htmlspecialchars($coordenador->email); ?>">
        <?php echo htmlspecialchars($coordenador->email); ?></a>
    <?php if ($coordenador->celular !== '') : ?>
        <?php $celular = Text::sprintf('TPL_CENTRO_PREDIO_CELULAR', $coordenador->celular); ?>
        <div class="small" data-captura="ocultar"><?php echo htmlspecialchars($celular); ?></div>
    <?php endif; ?>
    <?php if ($coordenador->linkDoWhatsapp() !== '') : ?>
        <?php $whatsapp = htmlspecialchars($coordenador->linkDoWhatsapp()); ?>
        <a class="predio__whatsapp" href="<?php echo $whatsapp; ?>" target="_blank" rel="noopener">
            <?php echo Text::_('TPL_CENTRO_PREDIO_WHATSAPP'); ?></a>
    <?php endif; ?>
    <?php if ($coordenador->ramal !== '') : ?>
        <?php $ramal = Text::sprintf('TPL_CENTRO_PREDIO_RAMAL', $coordenador->ramal); ?>
        <div class="small"><?php echo htmlspecialchars($ramal); ?></div>
    <?php endif; ?>
</div>
