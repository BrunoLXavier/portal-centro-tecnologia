<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/** RN-25: visita e evento chegam por páginas separadas e ficam na mesma agenda. */
enum NaturezaPedido: string
{
    case Visita = 'visita';
    case Evento = 'evento';
}
