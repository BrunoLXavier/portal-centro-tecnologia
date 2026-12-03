<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/** Por onde a visita entrou na agenda (6.1); preenchida pelo sistema, nunca pela pessoa. */
enum OrigemVisita: string
{
    case Site = 'site';
    case Administracao = 'administracao';
}
