<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Date\Date;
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

    public static function horario(string $inicio, string $fim): string
    {
        return Text::sprintf('COM_CENTRO_DAS_AS', self::hora($inicio), self::hora($fim));
    }
}
