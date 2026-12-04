<?php

/** Tela 14: meus achados, com filtro, busca, "Ver mais" e o aviso de respostas novas (RF-ACH-02, RN-ACH-10). */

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
$base = 'index.php?option=com_achados&view=meusachados&filtro=' . $this->filtro;
$comBusca = $this->busca === '' ? $base : $base . '&buscar=' . rawurlencode($this->busca);
$verMais = Route::_($comBusca . '&ver=' . ($this->limite + HtmlView::PASSO));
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
    <?php // Formulário GET descarta a consulta do endereço da ação: os parâmetros da tela vão ocultos. ?>
    <form class="busca" method="get" action="<?php echo Route::_($base); ?>" role="search">
        <input type="hidden" name="option" value="com_achados">
        <input type="hidden" name="view" value="meusachados">
        <input type="hidden" name="filtro" value="<?php echo $this->escape($this->filtro); ?>">
        <input class="form-control" type="search" name="buscar" value="<?php echo $this->escape($this->busca); ?>"
            placeholder="<?php echo Text::_('COM_ACHADOS_MEUS_BUSCA'); ?>"
            aria-label="<?php echo Text::_('COM_ACHADOS_MEUS_BUSCA'); ?>">
        <button class="btn btn-primary" type="submit"><?php echo Text::_('COM_ACHADOS_MEUS_BUSCAR'); ?></button>
    </form>
    <?php if ($this->busca !== '') : ?>
        <a class="busca__limpar" href="<?php echo Route::_($base); ?>">
            <?php echo Text::_('COM_ACHADOS_MEUS_LIMPAR'); ?></a>
    <?php endif; ?>
    <?php if ($this->achados === []) : ?>
        <p><?php echo Text::_($this->busca === '' ? 'COM_ACHADOS_MEUS_VAZIO' : 'COM_ACHADOS_MEUS_NADA'); ?></p>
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
    <?php if ($this->temMais) : ?>
        <a class="btn btn-outline-primary w-100" href="<?php echo $verMais; ?>">
            <?php echo Text::_('COM_ACHADOS_MEUS_VER_MAIS'); ?></a>
    <?php endif; ?>
</div>
