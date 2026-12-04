<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

/** RN-ACH-06: limite diário de achados por pessoa; zero é sem limite, e não vale para a administração. */
final class LimiteDiario
{
    public static function permite(int $jaHoje, int $limite, bool $ehAdministracao): bool
    {
        return $limite <= 0 || $ehAdministracao || $jaHoje < $limite;
    }
}
