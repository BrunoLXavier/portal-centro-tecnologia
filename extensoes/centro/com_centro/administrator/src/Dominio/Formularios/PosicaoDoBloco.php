<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** RN-116: o Solicitante fica sempre no início e a ciência dos prazos sempre no fim. */
enum PosicaoDoBloco: string
{
    case Livre = 'livre';
    case Primeiro = 'primeiro';
    case Ultimo = 'ultimo';
}
