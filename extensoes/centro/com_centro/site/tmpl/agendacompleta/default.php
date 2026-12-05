<?php

/**
 * Agenda completa (RN-94, telas 2 e 3 do mockup dos achados 88 a 92): abas Semana e Mês, filtros por texto, dia,
 * sala e unidade, e anterior/próxima. A semana mostra o mesmo cartão da página inicial; o mês, até dois pedidos
 * por dia e "+N", com o dia levando à semana dele.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\FiltroDaAgenda;
use Firjan\Component\Centro\Site\Helper\CartaoDaAgenda;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Agendacompleta\HtmlView $this */

$filtro = $this->filtro;
$doMes = $filtro->visao === FiltroDaAgenda::MES;
$endereco = fn (array $mudar): string => Route::_('index.php?option=com_centro&view=agendacompleta&' . http_build_query(
    array_filter($mudar + [
        'visao' => $filtro->visao,
        'dia' => $filtro->dia->format('Y-m-d'),
        'texto' => $filtro->texto,
        'sala' => $filtro->sala,
        'unidade' => $filtro->unidade,
    ], static fn (string $valor): bool => $valor !== '')
));
$passo = $doMes ? 'month' : 'week';
$anterior = $endereco(['dia' => $filtro->dia->modify("-1 {$passo}")->format('Y-m-d')]);
$proxima = $endereco(['dia' => $filtro->dia->modify("+1 {$passo}")->format('Y-m-d')]);
$titulo = $doMes ? Formato::mesEAno($filtro->dia)
    : Formato::intervaloDeDias(array_key_first($this->porDia), array_key_last($this->porDia));
$selecao = function (string $nome, string $todos, array $opcoes, string $atual): string {
    $html = '<label class="visually-hidden" for="agenda-' . $nome . '">' . Text::_($todos) . '</label>'
        . '<select class="form-select" id="agenda-' . $nome . '" name="' . $nome . '"><option value="">'
        . Text::_($todos) . '</option>';
    foreach ($opcoes as $opcao) {
        $html .= '<option' . ($opcao === $atual ? ' selected' : '') . '>' . $this->escape($opcao) . '</option>';
    }

    return $html . '</select>';
};
?>
<div class="centro-agenda centro-agenda-completa">
    <h1><?php echo Text::_('COM_CENTRO_AGENDA_COMPLETA_TITULO'); ?></h1>
    <nav class="centro-agenda-completa__abas" aria-label="<?php echo Text::_('COM_CENTRO_AGENDA_COMPLETA_VISAO'); ?>">
        <a href="<?php echo $endereco(['visao' => FiltroDaAgenda::SEMANA]); ?>"<?php
            echo $doMes ? '' : ' aria-current="page"'; ?>><?php echo Text::_('COM_CENTRO_AGENDA_SEMANA'); ?></a>
        <a href="<?php echo $endereco(['visao' => FiltroDaAgenda::MES]); ?>"<?php
            echo $doMes ? ' aria-current="page"' : ''; ?>><?php echo Text::_('COM_CENTRO_AGENDA_MES'); ?></a>
    </nav>
    <?php // O formulário GET repete a view (seção 15 do AGENTS.md). ?>
    <form method="get" action="<?php echo Route::_('index.php'); ?>" class="centro-agenda-completa__filtros">
        <input type="hidden" name="option" value="com_centro">
        <input type="hidden" name="view" value="agendacompleta">
        <input type="hidden" name="visao" value="<?php echo $this->escape($filtro->visao); ?>">
        <label class="visually-hidden" for="agenda-texto"><?php echo Text::_('COM_CENTRO_AGENDA_BUSCAR'); ?></label>
        <input class="form-control" type="search" id="agenda-texto" name="texto"
            value="<?php echo $this->escape($filtro->texto); ?>"
            placeholder="<?php echo Text::_('COM_CENTRO_AGENDA_BUSCAR'); ?>">
        <label class="visually-hidden" for="agenda-dia"><?php echo Text::_('COM_CENTRO_AGENDA_DIA'); ?></label>
        <input class="form-control" type="date" id="agenda-dia" name="dia"
            value="<?php echo $filtro->dia->format('Y-m-d'); ?>">
        <?php echo $selecao('sala', 'COM_CENTRO_AGENDA_TODAS_SALAS', $this->salas, $filtro->sala)
            . $selecao('unidade', 'COM_CENTRO_AGENDA_TODAS_UNIDADES', $this->unidades, $filtro->unidade); ?>
        <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CENTRO_AGENDA_FILTRAR'); ?></button>
    </form>
    <div class="centro-agenda-completa__navegacao">
        <a href="<?php echo $anterior; ?>"><?php echo Text::_($doMes ? 'COM_CENTRO_AGENDA_MES_ANTERIOR'
            : 'COM_CENTRO_AGENDA_SEMANA_ANTERIOR'); ?></a>
        <h2 class="h5 mb-0"><?php echo $this->escape($titulo); ?></h2>
        <a href="<?php echo $proxima; ?>"><?php echo Text::_($doMes ? 'COM_CENTRO_AGENDA_MES_SEGUINTE'
            : 'COM_CENTRO_AGENDA_SEMANA_SEGUINTE'); ?></a>
    </div>
    <?php echo $this->loadTemplate($doMes ? 'mes' : 'semana'); ?>
</div>
