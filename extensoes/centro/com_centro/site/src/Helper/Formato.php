<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Date\Date;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Datas e horas das visitas como o mockup escreve: "quinta-feira, 10 de dezembro", "14h às 16h30". */
final class Formato
{
    /** A data da visita já é local (DATE): formatada em UTC, sem conversão de fuso. */
    public static function dia(string $data): string
    {
        $dia = new Date($data . ' 12:00:00', 'UTC');

        return $dia->format('l', false, true) . ', ' . $dia->format('j', false, false) . ' de '
            . mb_strtolower($dia->format('F', false, true));
    }

    /** "Dezembro de 2026", no título da visão de mês da agenda completa (RN-94). */
    public static function mesEAno(\DateTimeImmutable $dia): string
    {
        $data = new Date($dia->format('Y-m-d') . ' 12:00:00', 'UTC');

        return $data->format('F', false, true) . ' de ' . $data->format('Y', false, false);
    }

    /** "7 a 13 de dezembro" ou "30 de novembro a 6 de dezembro", no título da visão de semana (RN-94). */
    public static function intervaloDeDias(?string $primeiro, ?string $ultimo): string
    {
        if ($primeiro === null || $ultimo === null) {
            return '';
        }
        $inicio = new Date($primeiro . ' 12:00:00', 'UTC');
        $fim = new Date($ultimo . ' 12:00:00', 'UTC');
        $mesDoFim = mb_strtolower($fim->format('F', false, true));
        $mesDoInicio = mb_strtolower($inicio->format('F', false, true));

        return $inicio->format('j', false, false) . ($mesDoInicio === $mesDoFim ? '' : ' de ' . $mesDoInicio)
            . ' a ' . $fim->format('j', false, false) . ' de ' . $mesDoFim;
    }

    /** "Sex", para os dias que não são hoje na agenda da semana. */
    public static function diaCurto(string $data): string
    {
        return (new Date($data . ' 12:00:00', 'UTC'))->format('D', false, true);
    }

    /** HH:MM ou HH:MM:SS para "14h" ou "14h30". */
    public static function hora(string $horario): string
    {
        [$hora, $minuto] = array_map('intval', explode(':', $horario) + [0, 0]);

        return $minuto === 0 ? "{$hora}h" : sprintf('%dh%02d', $hora, $minuto);
    }

    /** Instante gravado em UTC (publicação de artigo) no fuso do site: "23 de novembro de 2026". */
    public static function dataLonga(string $instanteUtc): string
    {
        $parte = static fn (string $formato): string => (string) HTMLHelper::_('date', $instanteUtc, $formato);

        return $parte('j') . ' de ' . mb_strtolower($parte('F')) . ' de ' . $parte('Y');
    }

    /** "23 nov", nas listas de notícias. */
    public static function dataCurta(string $instanteUtc): string
    {
        $mes = (string) HTMLHelper::_('date', $instanteUtc, 'M');

        return HTMLHelper::_('date', $instanteUtc, 'j') . ' ' . mb_strtolower($mes);
    }

    public static function horario(string $inicio, string $fim): string
    {
        return Text::sprintf('COM_CENTRO_DAS_AS', self::hora($inicio), self::hora($fim));
    }

    /**
     * RN-17: "Quinta-feira, 10 de dezembro, das 9h às 12h" ou, quando atravessa dias, "De quinta-feira, 10 de
     * dezembro, às 9h, a sexta-feira, 11 de dezembro, às 12h". Relógio de parede, sem fuso.
     */
    public static function periodo(\DateTimeImmutable $inicio, \DateTimeImmutable $fim): string
    {
        [$diaDoInicio, $diaDoFim] = [$inicio->format('Y-m-d'), $fim->format('Y-m-d')];
        if ($diaDoInicio === $diaDoFim) {
            return Text::sprintf(
                'COM_CENTRO_AGENDA_DIA_HORARIO',
                self::dia($diaDoInicio),
                self::hora($inicio->format('H:i')),
                self::hora($fim->format('H:i'))
            );
        }

        return Text::sprintf(
            'COM_CENTRO_AGENDA_PERIODO',
            mb_strtolower(self::dia($diaDoInicio)),
            self::hora($inicio->format('H:i')),
            mb_strtolower(self::dia($diaDoFim)),
            self::hora($fim->format('H:i'))
        );
    }

    /** "qui 10/12, 9h", para avisos que cabem numa linha. */
    public static function instanteCurto(\DateTimeImmutable $instante): string
    {
        return mb_strtolower(self::diaCurto($instante->format('Y-m-d'))) . ' ' . $instante->format('d/m') . ', '
            . self::hora($instante->format('H:i'));
    }
}
