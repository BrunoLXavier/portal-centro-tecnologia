<?php

/**
 * Agenda do dia (RN-196, altera RN-19): mais sucinta que a semana, uma linha por visita com hora e nome; o local só
 * em "Agora" e "A seguir". As realizadas ficam recolhidas; sem mais nada hoje, o dia da próxima numa faixa própria.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Site\Helper\CartaoDaAgenda;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AgendaPublica $agenda */
/** @var string $hoje */

$diaPorExtenso = static fn (string $dia): string => mb_strtolower(mb_substr(Formato::dia($dia), 0, 1))
    . mb_substr(Formato::dia($dia), 1);
$doDia = array_values(array_filter(
    $agenda->visitas,
    static fn (ItemDaAgenda $item): bool => $item->pedaco?->dia->format('Y-m-d') === $hoje
));
$realizadas = array_values(array_filter($doDia, static fn (ItemDaAgenda $item): bool => $item->realizada));
$restantes = array_values(array_filter($doDia, static fn (ItemDaAgenda $item): bool => !$item->realizada));
$agora = $agenda->emAndamento?->visita;
$aSeguir = $agenda->aSeguir?->visita;
// O `??` não protege uma cadeia que termina em método: sem a lista, o PHP avisava a cada página.
$proximoDia = ($agenda->diaDoProximo[0] ?? null)?->pedaco?->dia->format('Y-m-d');
$amanha = (new \DateTimeImmutable($hoje))->modify('+1 day')->format('Y-m-d');

// Uma linha: hora do dia, nome (com "dia 2 de 3" no evento de vários dias), o local e o selo só no destaque.
$linha = static function (ItemDaAgenda $item, string $selo = '', string $classe = ''): string {
    $pedaco = $item->pedaco;
    $nome = $item->visita->titulo() . ($pedaco !== null && $pedaco->totalDeDias > 1
        ? ' ' . Text::sprintf('COM_CENTRO_AGENDA_DIA_DE', $pedaco->numero, $pedaco->totalDeDias) : '');
    $inicio = $pedaco?->inicio ?? $item->visita->intervalo->inicio;

    return '<div class="centro-agenda__linha' . ($classe === '' ? '' : ' centro-agenda__linha--' . $classe) . '">'
        . '<span class="centro-agenda__hora">' . Formato::hora($inicio->format('H:i')) . '</span>'
        . '<span class="centro-agenda__nome">' . htmlspecialchars($nome) . '</span>'
        . ($selo === '' ? '' : '<span class="centro-agenda__local">'
            . htmlspecialchars(CartaoDaAgenda::onde($item->visita)) . '</span><span class="centro-agenda__selo '
            . 'centro-agenda__selo--' . $classe . '">' . Text::_($selo) . '</span>')
        . '</div>';
};
$faixa = static fn (string $titulo, string $dia, string $conta = ''): string => '<div class="centro-agenda__faixa">'
    . '<strong>' . Text::_($titulo) . '</strong> <span>' . htmlspecialchars($diaPorExtenso($dia)) . '</span>'
    . ($conta === '' ? '' : '<span class="centro-agenda__conta">' . Text::_($conta) . '</span>') . '</div>';
?>
<div class="card centro-agenda__dia mb-3">
    <?php echo $faixa('COM_CENTRO_AGENDA_HOJE', $hoje, $restantes === [] && $doDia !== []
        ? 'COM_CENTRO_AGENDA_NADA_MAIS' : ''); ?>
    <?php if ($realizadas !== []) : ?>
        <details class="centro-agenda__realizadas">
            <summary><?php echo count($realizadas) === 1 ? Text::_('COM_CENTRO_AGENDA_REALIZADA_1')
                : Text::sprintf('COM_CENTRO_AGENDA_REALIZADAS', count($realizadas)); ?></summary>
            <?php foreach ($realizadas as $item) : ?>
                <?php echo $linha($item); ?>
            <?php endforeach; ?>
        </details>
    <?php endif; ?>
    <?php foreach ($restantes as $item) : ?>
        <?php if ($agora !== null && $item->visita === $agora) : ?>
            <?php echo $linha($item, 'COM_CENTRO_AGENDA_AGORA', 'agora'); ?>
        <?php elseif ($aSeguir !== null && $item->visita === $aSeguir) : ?>
            <?php echo $linha($item, 'COM_CENTRO_AGENDA_A_SEGUIR', 'a-seguir'); ?>
        <?php else : ?>
            <?php echo $linha($item); ?>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if ($doDia === []) : ?>
        <p class="centro-agenda__vazio"><?php echo Text::_('COM_CENTRO_AGENDA_NADA_HOJE'); ?></p>
    <?php endif; ?>
    <?php if ($proximoDia !== null) : ?>
        <?php echo $faixa(
            $proximoDia === $amanha ? 'COM_CENTRO_AGENDA_AMANHA' : 'COM_CENTRO_AGENDA_PROXIMA_VISITA',
            $proximoDia
        ); ?>
        <?php foreach ($agenda->diaDoProximo as $i => $item) : ?>
            <?php echo $i === 0 ? $linha($item, 'COM_CENTRO_AGENDA_A_SEGUIR', 'a-seguir') : $linha($item); ?>
        <?php endforeach; ?>
    <?php elseif ($doDia !== [] && $restantes === [] && $aSeguir === null) : ?>
        <p class="centro-agenda__vazio"><?php echo Text::_('COM_CENTRO_AGENDA_NENHUMA_PROXIMA'); ?></p>
    <?php endif; ?>
</div>
