<?php

/**
 * Página inicial: cartão "Agora / A seguir" e agenda da semana, com o HTML do mockup.
 * Só VisitaPublica chega aqui (RN-18); o estilo vem do tema (tpl_centro, leitura.css).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\PedacoDoDia;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\Novidades;
use Joomla\CMS\Language\Text;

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
$linha = fn (string $rotulo, string $valor): string => $valor === '' ? ''
    : '<dt>' . Text::_($rotulo) . '</dt><dd>' . $this->escape($valor) . '</dd>';
$linhas = fn (string $rotulo, array $valores): string => $valores === [] ? ''
    : '<dt>' . Text::_($rotulo) . '</dt><dd>' . implode('<br>', array_map($this->escape(...), $valores)) . '</dd>';
// RN-17: o evento mostra "Evento" ao lado da sala.
$onde = static fn (VisitaPublica $visita): string => implode(', ', array_filter([
    $visita->natureza === NaturezaPedido::Evento ? Text::_('COM_CENTRO_AGENDA_EVENTO') : null,
    $visita->sala,
]));
// RN-20: coluna da esquerda. Pedido de um dia: início e fim hoje, ou dia e início; de vários dias: dia e início,
// "dia todo" ou "até 12h".
$colunaDaHora = static function (PedacoDoDia $pedaco) use ($hoje, $hora): array {
    $dia = $pedaco->dia->format('Y-m-d');
    if ($pedaco->totalDeDias === 1) {
        return $dia === $hoje ? [$hora($pedaco->inicio), $hora($pedaco->fim)]
            : [Formato::diaCurto($dia), $hora($pedaco->inicio)];
    }
    $segunda = match (true) {
        $pedaco->ehPrimeiro() => $hora($pedaco->inicio),
        $pedaco->ehUltimo() => Text::sprintf('COM_CENTRO_AGENDA_ATE', $hora($pedaco->fim)),
        default => Text::_('COM_CENTRO_AGENDA_DIA_TODO'),
    };

    return [Formato::diaCurto($dia), $segunda];
};
$marcaDosDias = static fn (VisitaPublica $visita, PedacoDoDia $pedaco): string => match (true) {
    $pedaco->totalDeDias === 1 => '',
    $pedaco->ehPrimeiro() => Text::sprintf(
        'COM_CENTRO_AGENDA_DIAS',
        $pedaco->totalDeDias,
        $diaCurtoDoFim($visita),
        $hora($visita->intervalo->fim)
    ),
    default => Text::sprintf('COM_CENTRO_AGENDA_ENESIMO_DIA', $pedaco->numero, $pedaco->totalDeDias),
};
$periodo = static function (VisitaPublica $visita) use ($diaDe, $hora): string {
    [$inicio, $fim] = [$visita->intervalo->inicio, $visita->intervalo->fim];
    if ($diaDe($inicio) === $diaDe($fim)) {
        $dia = Formato::dia($diaDe($inicio));

        return Text::sprintf('COM_CENTRO_AGENDA_DIA_HORARIO', $dia, $hora($inicio), $hora($fim));
    }

    return Text::sprintf(
        'COM_CENTRO_AGENDA_PERIODO',
        mb_strtolower(Formato::dia($diaDe($inicio))),
        $hora($inicio),
        mb_strtolower(Formato::dia($diaDe($fim))),
        $hora($fim)
    );
};
?>
<div class="centro-agenda" id="agenda">
    <h1 class="visually-hidden"><?php echo Text::_('COM_CENTRO_AGENDA_TITULO'); ?></h1>
    <div class="card card-body mb-3" data-ourela-inicio>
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

    <?php // Losango laranja na ourela com visita nova nos últimos 7 dias (RN-46, achado 77). ?>
    <h2 class="h4"<?php echo Novidades::naAgenda() ? ' data-novidade' : ''; ?>>
        <?php echo Text::_('COM_CENTRO_AGENDA_DA_SEMANA'); ?></h2>
    <?php if ($agenda->visitas === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_AGENDA_SEMANA_VAZIA'); ?></p>
    <?php endif; ?>
    <?php foreach ($agenda->visitas as $item) : ?>
        <?php /** @var ItemDaAgenda $item */ ?>
        <?php [$visita, $pedaco] = [$item->visita, $item->pedaco]; ?>
        <?php if ($pedaco === null) {
            continue;
        } ?>
        <?php $realizada = $item->realizada ? ' centro-agenda__realizada' : ''; ?>
        <?php $marca = $marcaDosDias($visita, $pedaco); ?>
        <?php // Chamado 66: o cartão se abre ali mesmo; só dados de VisitaPublica, nada de quem pediu (RN-18). ?>
        <details class="card card-body mb-2 centro-agenda__visita<?php echo $realizada; ?>">
            <summary class="d-flex gap-3">
            <div class="centro-agenda__hora fs-5">
                <?php echo implode('<br>', array_map($this->escape(...), $colunaDaHora($pedaco))); ?>
            </div>
            <div>
                <div class="fw-medium"><?php echo $this->escape($visita->titulo()); ?></div>
                <?php if ($onde($visita) !== '') : ?>
                    <div class="small"><?php echo $this->escape($onde($visita)); ?></div>
                <?php endif; ?>
                <?php if ($marca !== '') : ?>
                    <span class="centro-agenda__dias"><?php echo $this->escape($marca); ?></span>
                <?php endif; ?>
                <?php if ($item->realizada) : ?>
                    <div class="small"><?php echo Text::_('COM_CENTRO_ESTADO_REALIZADA'); ?></div>
                <?php endif; ?>
                <?php if ($item->conflitoAs !== null) : ?>
                    <?php $conflito = Text::sprintf('COM_CENTRO_AGENDA_CONFLITO', Formato::hora($item->conflitoAs)); ?>
                    <div class="small mt-1 centro-agenda__conflito"><?php echo $this->escape($conflito); ?></div>
                <?php endif; ?>
            </div>
            </summary>
            <dl class="centro-agenda__detalhes">
                <?php echo $linha('COM_CENTRO_AGENDA_HORARIO', $periodo($visita))
                    . $linhas('COM_CENTRO_AGENDA_ORGANIZACOES', $visita->organizacoes)
                    . $linha('COM_CENTRO_AGENDA_TIPO', $visita->tipo)
                    . $linha('COM_CENTRO_AGENDA_OBJETIVO', $visita->objetivo)
                    . $linha('COM_CENTRO_AGENDA_INTERESSE', $visita->areaDeInteresse)
                    . $linhas('COM_CENTRO_AGENDA_LABORATORIOS', $visita->laboratorios)
                    . $linhas('COM_CENTRO_AGENDA_PUBLICO', $visita->publicos)
                    . $linha('COM_CENTRO_AGENDA_UNIDADE', $visita->unidade); ?>
            </dl>
        </details>
    <?php endforeach; ?>
</div>
