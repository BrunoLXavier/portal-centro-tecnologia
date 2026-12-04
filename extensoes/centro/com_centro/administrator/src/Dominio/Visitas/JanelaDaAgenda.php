<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;

/**
 * RN-20: a agenda da semana vai de segunda a sexta da semana corrente; a partir do dia e da hora configurados
 * (padrão: sexta ao meio-dia), vai até a sexta da semana seguinte.
 */
final class JanelaDaAgenda
{
    private const SEGUNDA_A_SEXTA = 4;
    private const UMA_SEMANA = 7;

    /**
     * @param int $diaSemanaSeguinte dia da semana pela ISO 8601: 1 = segunda, 7 = domingo
     * @param string $horaSemanaSeguinte HH:MM, no horário local
     */
    public function periodo(DateTimeImmutable $agora, int $diaSemanaSeguinte, string $horaSemanaSeguinte): Periodo
    {
        $segunda = $agora->setTime(0, 0)->modify('-' . ((int) $agora->format('N') - 1) . ' days');
        [$hora, $minuto] = array_map('intval', explode(':', $horaSemanaSeguinte) + [0, 0]);
        $inicioDaSeguinte = $segunda->modify('+' . ($diaSemanaSeguinte - 1) . ' days')->setTime($hora, $minuto);
        $dias = self::SEGUNDA_A_SEXTA + ($agora >= $inicioDaSeguinte ? self::UMA_SEMANA : 0);

        return new Periodo($segunda, $segunda->modify("+{$dias} days"));
    }
}
