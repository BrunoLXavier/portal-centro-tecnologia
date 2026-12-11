<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\VisitaPublica;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\PedacoDoDia;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * O cartão de um pedido na agenda (chamado 66, RN-17, RN-20), igual na página inicial e na agenda completa
 * (RN-94): abre ali mesmo e só mostra dados de VisitaPublica, nada de quem pediu (RN-18).
 */
final class CartaoDaAgenda
{
    public static function html(ItemDaAgenda $item, PedacoDoDia $pedaco): string
    {
        $visita = $item->visita;
        $realizada = $item->realizada ? ' centro-agenda__realizada' : '';
        $marca = self::marcaDosDias($visita, $pedaco);
        $resumo = '<div class="fw-medium">' . self::e($visita->titulo()) . '</div>'
            . (self::onde($visita) === '' ? '' : '<div class="small">' . self::e(self::onde($visita)) . '</div>')
            . ($marca === '' ? '' : '<span class="centro-agenda__dias">' . self::e($marca) . '</span>')
            . ($item->realizada ? '<div class="small">' . Text::_('COM_CENTRO_ESTADO_REALIZADA') . '</div>' : '')
            . ($item->conflitoAs === null ? '' : '<div class="small mt-1 centro-agenda__conflito">'
                . self::e(Text::sprintf('COM_CENTRO_AGENDA_CONFLITO', Formato::hora($item->conflitoAs))) . '</div>');

        [$data, $horas] = self::colunaDaHora($pedaco, $visita);
        $embaixo = implode('', array_map(
            static fn (string $linha): string => '<span>' . self::e($linha) . '</span>',
            $horas
        ));

        return '<details class="card card-body mb-2 centro-agenda__visita' . $realizada . '">'
            . '<summary class="d-flex gap-3"><div class="centro-agenda__hora centro-agenda__quando">'
            . '<strong>' . self::e($data) . '</strong>' . $embaixo . '</div><div>' . $resumo . '</div></summary>'
            . self::detalhes($visita) . '</details>';
    }

    /** RN-17: o evento mostra "Evento" ao lado da sala. */
    public static function onde(VisitaPublica $visita): string
    {
        return implode(', ', array_filter([
            $visita->natureza === NaturezaPedido::Evento ? Text::_('COM_CENTRO_AGENDA_EVENTO') : null,
            $visita->sala,
        ]));
    }

    private static function detalhes(VisitaPublica $visita): string
    {
        // RN-200: com dias próprios, um horário por dia.
        $periodos = array_map(
            static fn (Intervalo $dia): string => Formato::periodo($dia->inicio, $dia->fim),
            $visita->dias()
        );

        return '<dl class="centro-agenda__detalhes">'
            . self::linha('COM_CENTRO_AGENDA_HORARIO', $periodos)
            . self::linha('COM_CENTRO_AGENDA_ORGANIZACOES', $visita->organizacoes)
            . self::linha('COM_CENTRO_AGENDA_TIPO', [$visita->tipo])
            . self::linha('COM_CENTRO_AGENDA_OBJETIVO', [$visita->objetivo])
            . self::linha('COM_CENTRO_AGENDA_INTERESSE', [$visita->areaDeInteresse])
            . self::linha('COM_CENTRO_AGENDA_LABORATORIOS', $visita->laboratorios)
            . self::linha('COM_CENTRO_AGENDA_PUBLICO', $visita->publicos)
            . self::linha('COM_CENTRO_AGENDA_UNIDADE', [$visita->unidade]) . '</dl>';
    }

    /** @param list<string> $valores */
    private static function linha(string $rotulo, array $valores): string
    {
        $valores = array_values(array_filter($valores, static fn (string $valor): bool => $valor !== ''));

        return $valores === [] ? ''
            : '<dt>' . Text::_($rotulo) . '</dt><dd>' . implode('<br>', array_map(self::e(...), $valores)) . '</dd>';
    }

    /**
     * RN-187: em cima, o dia da semana abreviado e a data ("Ter 08/12/26"); embaixo, "início às fim" ("9h às 11h30").
     * No pedido de mais de um dia, o primeiro dia acrescenta "até Sex 11/12"; os seguintes mostram só "até 12h" no
     * último dia, porque a marca "Nº dia de N" já diz que o pedido continua.
     *
     * @return array{string, list<string>} a data e as linhas de baixo
     */
    private static function colunaDaHora(PedacoDoDia $pedaco, VisitaPublica $visita): array
    {
        $fim = $visita->intervalo->fim;
        $data = Formato::diaCurto($pedaco->dia->format('Y-m-d')) . ' ' . $pedaco->dia->format('d/m/y');
        // RN-200: o dia com horário próprio mostra só o horário dele.
        if (count($visita->dias()) > 1) {
            return [$data, [Formato::horario($pedaco->inicio->format('H:i'), $pedaco->fim->format('H:i'))]];
        }
        if (!$pedaco->ehPrimeiro()) {
            $ate = Text::sprintf('COM_CENTRO_AGENDA_ATE', self::hora($fim));

            return [$data, $pedaco->ehUltimo() ? [$ate] : []];
        }
        $horas = [Formato::horario($visita->intervalo->inicio->format('H:i'), $fim->format('H:i'))];
        if ($pedaco->totalDeDias > 1) {
            $horas[] = Text::sprintf(
                'COM_CENTRO_AGENDA_ATE',
                Formato::diaCurto($fim->format('Y-m-d')) . ' ' . $fim->format('d/m')
            );
        }

        return [$data, $horas];
    }

    private static function marcaDosDias(VisitaPublica $visita, PedacoDoDia $pedaco): string
    {
        $fim = $visita->intervalo->fim;

        return match (true) {
            $pedaco->totalDeDias === 1 => '',
            count($visita->dias()) > 1
                => Text::sprintf('COM_CENTRO_AGENDA_DIA_N_DE', $pedaco->numero, $pedaco->totalDeDias),
            $pedaco->ehPrimeiro() => Text::sprintf(
                'COM_CENTRO_AGENDA_DIAS',
                $pedaco->totalDeDias,
                mb_strtolower(Formato::diaCurto($fim->format('Y-m-d'))),
                self::hora($fim)
            ),
            default => Text::sprintf('COM_CENTRO_AGENDA_ENESIMO_DIA', $pedaco->numero, $pedaco->totalDeDias),
        };
    }

    private static function hora(DateTimeImmutable $instante): string
    {
        return Formato::hora($instante->format('H:i'));
    }

    private static function e(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
