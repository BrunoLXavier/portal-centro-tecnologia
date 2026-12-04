<?php

/** Tela 8: meus envios (RF-50), parte das visitas. A parte das pautas entra na tarefa 9. */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Meusenvios\HtmlView $this */

$exigeMotivo = ['recusada', 'cancelada'];
?>
<div class="centro-meus-envios">
    <h1><?php echo Text::_('COM_CENTRO_MEUS_ENVIOS_TITULO'); ?></h1>
    <h2><?php echo Text::_('COM_CENTRO_MEUS_ENVIOS_VISITAS'); ?></h2>
    <?php if ($this->visitas === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_MEUS_ENVIOS_NENHUMA_VISITA'); ?></p>
    <?php endif; ?>
    <?php foreach ($this->visitas as $visita) : ?>
        <?php $lugar = implode(', ', array_filter([(string) $visita->sala, (string) $visita->andar])); ?>
        <div class="card card-body mb-2">
            <span class="badge text-bg-light align-self-start">
                <?php echo Text::_('COM_CENTRO_ESTADO_' . strtoupper((string) $visita->estado)); ?></span>
            <div class="fw-medium mt-1"><?php echo $this->escape((string) $visita->organizacao); ?></div>
            <div class="small"><?php echo $this->escape(implode(', ', array_filter([
                Formato::dia((string) $visita->data),
                Formato::horario((string) $visita->inicio, (string) $visita->fim),
                $lugar,
            ]))); ?></div>
            <?php if (in_array($visita->estado, $exigeMotivo, true) && $visita->motivo !== null) : ?>
                <?php $motivo = Text::sprintf('COM_CENTRO_MEUS_ENVIOS_MOTIVO', (string) $visita->motivo); ?>
                <div class="small"><?php echo $this->escape($motivo); ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <a class="btn btn-primary mt-2" href="<?php echo Route::_('index.php?option=com_centro&view=pedido'); ?>">
        <?php echo Text::_('COM_CENTRO_PEDIR_VISITA'); ?></a>
</div>
