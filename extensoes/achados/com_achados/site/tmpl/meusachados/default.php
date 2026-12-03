<?php

/** Tela 14: meus achados, com filtro e o aviso de respostas novas (RF-ACH-02, RN-ACH-10). */

declare(strict_types=1);

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Blx\Component\Achados\Administrator\Helper\Resumo;
use Blx\Component\Achados\Site\View\Meusachados\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var HtmlView $this */

$listas = AchadosComponent::instancia()->listas();
?>
<div class="achados-meus">
    <h1><?php echo Text::_('COM_ACHADOS_MEUS'); ?></h1>
    <nav class="filtros" aria-label="<?php echo Text::_('COM_ACHADOS_FILTRO_ESTADO'); ?>">
        <?php foreach (array_keys(HtmlView::FILTROS) as $filtro) : ?>
            <?php $atual = $filtro === $this->filtro; ?>
            <a class="filtro<?php echo $atual ? ' filtro--atual" aria-current="page' : ''; ?>"
                href="<?php echo Route::_('index.php?option=com_achados&view=meusachados&filtro=' . $filtro); ?>">
                <?php echo Text::_('COM_ACHADOS_MEUS_' . strtoupper($filtro)); ?></a>
        <?php endforeach; ?>
    </nav>
    <?php if ($this->achados === []) : ?>
        <p><?php echo Text::_('COM_ACHADOS_MEUS_VAZIO'); ?></p>
    <?php endif; ?>
    <?php foreach ($this->achados as $achado) : ?>
        <?php $novas = $this->novas[(int) $achado->id] ?? 0; ?>
        <?php $quando = HTMLHelper::_('date', (string) $achado->criado_em, Text::_('COM_ACHADOS_FORMATO_DATA')); ?>
        <div class="card card-body mb-2">
            <?php $estado = $listas->nomeDoEstado(EstadoAchado::from((string) $achado->estado)); ?>
            <?php $abrir = Route::_('index.php?option=com_achados&view=achado&id=' . (int) $achado->id); ?>
            <span class="badge text-bg-light align-self-start"><?php echo $this->escape($estado); ?></span>
            <a class="fw-medium mt-1" href="<?php echo $abrir; ?>">
                <?php echo $this->escape(Resumo::tela($achado)); ?></a>
            <?php $resumo = $quando . '. ' . Resumo::marcacoes($achado->marcacoes); ?>
            <div class="small"><?php echo $this->escape($resumo); ?></div>
            <?php if ($novas > 0) : ?>
                <div class="small fw-medium"><?php echo Text::plural('COM_ACHADOS_N_RESPOSTAS_NOVAS', $novas); ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
