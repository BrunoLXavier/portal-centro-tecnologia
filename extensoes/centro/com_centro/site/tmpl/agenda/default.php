<?php

/**
 * Página inicial: cartão "Agora / A seguir" e agenda da semana, com o HTML do mockup.
 * Só VisitaPublica chega aqui (RN-18); o estilo final vem do tema (tarefa 7).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Agenda\HtmlView $this */

$agenda = $this->agenda;
$hoje = $agenda->agora->format('Y-m-d');
$diaDe = static fn (ItemDaAgenda $item): string => $item->visita->intervalo->inicio->format('Y-m-d');
$hora = static fn (\DateTimeImmutable $instante): string => Formato::hora($instante->format('H:i'));
$this->getDocument()->getWebAssetManager()->addInlineStyle(
    '.centro-agenda__agora{color:#c25e00}.centro-agenda__a-seguir{color:#2b3fa6}'
    . '.centro-agenda__conflito{color:#a3500a}.centro-agenda__realizada,.centro-agenda__realizada .small{color:#55657a}'
    . '.centro-agenda__hora{font-family:"Barlow Condensed",sans-serif;font-weight:500;min-width:58px;line-height:1.1}'
);
?>
<div class="centro-agenda">
    <h1 class="visually-hidden"><?php echo Text::_('COM_CENTRO_AGENDA_TITULO'); ?></h1>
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
                    <div class="fw-medium"><?php echo $this->escape($visita->organizacao); ?></div>
                    <div class="small"><?php echo $this->escape(implode(', ', array_filter([
                        $visita->sala,
                        Text::sprintf('COM_CENTRO_AGENDA_ATE', $hora($visita->intervalo->fim)),
                    ]))); ?></div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($agenda->aSeguir !== null) : ?>
            <?php $visita = $agenda->aSeguir->visita; ?>
            <?php $outroDia = $diaDe($agenda->aSeguir) !== $hoje; ?>
            <div class="d-flex gap-3 mt-2 pt-2 border-top">
                <div class="centro-agenda__hora centro-agenda__a-seguir fs-5">
                    <?php echo Text::_('COM_CENTRO_AGENDA_A_SEGUIR'); ?></div>
                <div>
                    <div class="fw-medium"><?php echo $this->escape($visita->organizacao); ?></div>
                    <div class="small"><?php echo $this->escape(implode(', ', array_filter([
                        $visita->sala,
                        $outroDia ? Formato::dia($diaDe($agenda->aSeguir)) : null,
                        $hora($visita->intervalo->inicio),
                    ]))); ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <h2 class="h4"><?php echo Text::_('COM_CENTRO_AGENDA_DA_SEMANA'); ?></h2>
    <?php if ($agenda->visitas === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_AGENDA_SEMANA_VAZIA'); ?></p>
    <?php endif; ?>
    <?php foreach ($agenda->visitas as $item) : ?>
        <?php $visita = $item->visita; ?>
        <?php $deHoje = $diaDe($item) === $hoje; ?>
        <?php $realizada = $item->realizada ? ' centro-agenda__realizada' : ''; ?>
        <div class="card card-body mb-2 d-flex flex-row gap-3<?php echo $realizada; ?>">
            <div class="centro-agenda__hora fs-5">
                <?php echo $this->escape($deHoje
                    ? $hora($visita->intervalo->inicio) : Formato::diaCurto($diaDe($item))); ?><br>
                <?php echo $this->escape($deHoje
                    ? $hora($visita->intervalo->fim) : $hora($visita->intervalo->inicio)); ?>
            </div>
            <div>
                <div class="fw-medium"><?php echo $this->escape($visita->organizacao); ?></div>
                <?php if ($visita->sala !== null) : ?>
                    <div class="small"><?php echo $this->escape($visita->sala); ?></div>
                <?php endif; ?>
                <?php if ($item->realizada) : ?>
                    <div class="small"><?php echo Text::_('COM_CENTRO_ESTADO_REALIZADA'); ?></div>
                <?php endif; ?>
                <?php if ($item->conflitoAs !== null) : ?>
                    <?php $conflito = Text::sprintf('COM_CENTRO_AGENDA_CONFLITO', Formato::hora($item->conflitoAs)); ?>
                    <div class="small mt-1 centro-agenda__conflito"><?php echo $this->escape($conflito); ?></div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
