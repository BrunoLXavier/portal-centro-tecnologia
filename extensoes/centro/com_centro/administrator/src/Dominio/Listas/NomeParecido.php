<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

use Firjan\Component\Centro\Administrator\Dominio\Formatos\TextoDeBusca;

/**
 * RN-04 (chamado 101, 4B): dois nomes são parecidos quando, sem acento, sem maiúsculas, sem pontuação e sem as
 * terminações "S.A.", "S/A", "Ltda." e "ME", diferem em até dois caracteres ou um está contido no outro.
 */
final class NomeParecido
{
    private const DIFERENCA = 2;

    /** Abaixo disso, "contido no outro" acharia parecido demais (por exemplo, "rio" em qualquer nome). */
    private const MINIMO_CONTIDO = 4;

    public static function normalizado(string $nome): string
    {
        $semPontuacao = preg_replace('/[^a-z0-9]+/', ' ', TextoDeBusca::de($nome)) ?? '';
        $semTerminacao = preg_replace('/(?:\s+(?:s\s?a|ltda|me))+\s*$/', '', ' ' . $semPontuacao) ?? '';

        return trim($semTerminacao);
    }

    public static function entre(string $um, string $outro): bool
    {
        $a = self::normalizado($um);
        $b = self::normalizado($outro);
        if ($a === '' || $b === '') {
            return false;
        }
        if (levenshtein($a, $b) <= self::DIFERENCA) {
            return true;
        }
        [$curto, $longo] = strlen($a) <= strlen($b) ? [$a, $b] : [$b, $a];

        return strlen($curto) >= self::MINIMO_CONTIDO && str_contains($longo, $curto);
    }
}
