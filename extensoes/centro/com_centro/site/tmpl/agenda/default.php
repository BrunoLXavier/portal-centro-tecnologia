<?php

/**
 * Página inicial: cartão "Agora / A seguir" e agenda da semana, com o HTML do mockup.
 * Só VisitaPublica chega aqui (RN-18); o estilo vem do tema (tpl_centro, leitura.css).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Site\Helper\CartaoDaAgenda;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\Novidades;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Agenda\HtmlView $this */

$agenda = $this->agenda;
$hoje = $agenda->agora->format('Y-m-d');
$diaDe = static fn (\DateTimeImmutable $instante): string => $instante->format('Y-m-d');
$hora = static fn (\DateTimeImmutable $instante): string => Formato::hora($instante->format('H:i'));
$diaCurtoDoFim = static fn (VisitaPublica $visita): string => mb_strtolower(
    Formato::diaCurto($visita->intervalo->fim->format('Y-m-d'))
);
// "até 12h" no mesmo dia; "até sex 12h" quando o pedido termina noutro dia.
$ate = static fn (VisitaPublica $visita, string $dia): string => Text::sprintf(
    'COM_CENTRO_AGENDA_ATE',
    ($diaDe($visita->intervalo->fim) === $dia ? '' : $diaCurtoDoFim($visita) . ' ') . $hora($visita->intervalo->fim)
);
$onde = CartaoDaAgenda::onde(...);
?>
<div class="centro-agenda" id="agenda">
    <h1 class="visually-hidden"><?php echo Text::_('COM_CENTRO_AGENDA_TITULO'); ?></h1>
    <?php // Bloco Agenda da página inicial (RN-142); o losango laranja marca visita nova (RN-46, achado 77). ?>
    <h2 data-ourela-inicio<?php echo Novidades::naAgenda() ? ' data-novidade' : ''; ?>>
        <?php echo Text::_('COM_CENTRO_AGENDA_BLOCO'); ?></h2>
    <p class="bloco-frase"><?php echo Text::_('COM_CENTRO_AGENDA_FRASE'); ?></p>
    <div class="card card-body mb-3">
        <div class="small"><?php echo $this->escape(Formato::dia($hoje)); ?></div>
        <?php if ($agenda->emAndamento === null && $agenda->aSeguir === null) : ?>
            <p class="mb-0 mt-2"><?php echo Text::_('COM_CENTRO_AGENDA_NENHUMA_PROXIMA'); ?></p>
        <?php endif; ?>
        <?php if ($agenda->emAndamento !== null) : ?>
            <?php $visita = $agenda->emAndamento->visita; ?>
            <div class="d-flex gap-3 mt-2">
                <div class="centro-agenda__hora centro-agenda__agora fs-5">
                    <?php echo Text::_('COM_CENTRO_AGENDA_AGORA'); ?></div>
                <div>
                    <div class="fw-medium"><?php echo $this->escape($visita->titulo()); ?></div>
                    <div class="small"><?php echo $this->escape(implode(', ', array_filter([
                        $onde($visita),
                        $ate($visita, $hoje),
                    ]))); ?></div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($agenda->aSeguir !== null) : ?>
            <?php $visita = $agenda->aSeguir->visita; ?>
            <?php $outroDia = $diaDe($visita->intervalo->inicio) !== $hoje; ?>
            <div class="d-flex gap-3 mt-2 pt-2 border-top">
                <div class="centro-agenda__hora centro-agenda__a-seguir fs-5">
                    <?php echo Text::_('COM_CENTRO_AGENDA_A_SEGUIR'); ?></div>
                <div>
                    <div class="fw-medium"><?php echo $this->escape($visita->titulo()); ?></div>
                    <div class="small"><?php echo $this->escape(implode(', ', array_filter([
                        $onde($visita),
                        $outroDia ? Formato::dia($diaDe($visita->intervalo->inicio)) : null,
                        $hora($visita->intervalo->inicio),
                    ]))); ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <h3 class="h4"><?php echo Text::_('COM_CENTRO_AGENDA_DA_SEMANA'); ?></h3>
    <?php if ($agenda->visitas === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_AGENDA_SEMANA_VAZIA'); ?></p>
    <?php endif; ?>
    <?php foreach ($agenda->visitas as $item) : ?>
        <?php /** @var ItemDaAgenda $item */ ?>
        <?php [$visita, $pedaco] = [$item->visita, $item->pedaco]; ?>
        <?php if ($pedaco === null) {
            continue;
        } ?>
        <?php echo CartaoDaAgenda::html($item, $pedaco, $hoje); ?>
    <?php endforeach; ?>
    <?php // RN-94 (achado 89): o botão no fim da agenda leva à agenda completa. ?>
    <a class="btn btn-outline-primary w-100 mt-1 centro-agenda__completa"
        href="<?php echo Route::_('index.php?option=com_centro&view=agendacompleta'); ?>">
        <?php echo Text::_('COM_CENTRO_AGENDA_VER_COMPLETA'); ?></a>
</div>
