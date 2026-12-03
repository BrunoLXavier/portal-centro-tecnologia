<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Listas;

/** As três decisões da tela 21 sobre um texto de "Não está na lista" (RN-04). */
enum AcaoSugestao: string
{
    case CriarOpcao = 'criada';
    case Associar = 'associada';
    case Descartar = 'descartada';
}
