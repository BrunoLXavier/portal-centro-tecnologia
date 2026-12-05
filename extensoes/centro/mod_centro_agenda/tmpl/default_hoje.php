<?php

/**
 * Cartão "Agora / A seguir" do módulo de agenda (RN-19), com o HTML da antiga view da página inicial.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Site\Helper\CartaoDaAgenda;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AgendaPublica $agenda */
/** @var string $hoje */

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
    <div class="card card-body mb-3">
        <div class="small"><?php echo htmlspecialchars(Formato::dia($hoje)); ?></div>
        <?php if ($agenda->emAndamento === null && $agenda->aSeguir === null) : ?>
            <p class="mb-0 mt-2"><?php echo Text::_('COM_CENTRO_AGENDA_NENHUMA_PROXIMA'); ?></p>
        <?php endif; ?>
        <?php if ($agenda->emAndamento !== null) : ?>
            <?php $visita = $agenda->emAndamento->visita; ?>
            <div class="d-flex gap-3 mt-2">
                <div class="centro-agenda__hora centro-agenda__agora fs-5">
                    <?php echo Text::_('COM_CENTRO_AGENDA_AGORA'); ?></div>
                <div>
                    <div class="fw-medium"><?php echo htmlspecialchars($visita->titulo()); ?></div>
                    <div class="small"><?php echo htmlspecialchars(implode(', ', array_filter([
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
                    <div class="fw-medium"><?php echo htmlspecialchars($visita->titulo()); ?></div>
                    <div class="small"><?php echo htmlspecialchars(implode(', ', array_filter([
                        $onde($visita),
                        $outroDia ? Formato::dia($diaDe($visita->intervalo->inicio)) : null,
                        $hora($visita->intervalo->inicio),
                    ]))); ?></div>
                </div>
            </div>
        <?php endif; ?>
    </div>
