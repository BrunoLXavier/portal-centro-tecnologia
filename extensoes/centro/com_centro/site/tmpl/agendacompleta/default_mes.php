<?php

/**
 * A visão de mês da agenda completa (RN-94, tela 3): grade de segunda a domingo; cada dia mostra até dois pedidos
 * e "+N", e leva à semana daquele dia. Dia de fora do mês aparece esmaecido.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\FiltroDaAgenda;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Agendacompleta\HtmlView $this */

$filtro = $this->filtro;
$mes = $filtro->dia->format('Y-m');
$naSemana = fn (string $dia): string => Route::_('index.php?option=com_centro&view=agendacompleta&' . http_build_query(
    array_filter([
        'visao' => FiltroDaAgenda::SEMANA,
        'dia' => $dia,
        'texto' => $filtro->texto,
        'sala' => $filtro->sala,
        'unidade' => $filtro->unidade,
    ], static fn (string $valor): bool => $valor !== '')
));
?>
<div class="centro-agenda-completa__mes" role="table" aria-label="<?php echo Text::_('COM_CENTRO_AGENDA_MES'); ?>">
    <?php foreach (['SEG', 'TER', 'QUA', 'QUI', 'SEX', 'SAB', 'DOM'] as $semana) : ?>
        <div class="centro-agenda-completa__cabeca" role="columnheader">
            <?php echo Text::_('COM_CENTRO_AGENDA_' . $semana); ?></div>
    <?php endforeach; ?>
    <?php foreach ($this->porDia as $dia => $itens) : ?>
        <?php $classes = (substr($dia, 0, 7) === $mes ? '' : ' is-fora') . ($dia === $this->hoje ? ' is-hoje' : ''); ?>
        <a class="centro-agenda-completa__celula<?php echo $classes; ?>" role="cell"
            href="<?php echo $naSemana($dia); ?>">
            <b><?php echo (int) substr($dia, 8, 2); ?></b>
            <?php foreach (array_slice($itens, 0, 2) as $item) : ?>
                <span class="centro-agenda-completa__pedido">
                    <?php echo $this->escape($item->visita->titulo()); ?></span>
            <?php endforeach; ?>
            <?php if (count($itens) > 2) : ?>
                <span class="centro-agenda-completa__pedido">
                    <?php echo Text::sprintf('COM_CENTRO_AGENDA_MAIS', count($itens) - 2); ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
