<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

enum SituacaoDaEntrada
{
    case Entrou;
    case ForaDaFirjan;
    /** Conta bloqueada no site, ou e-mail já ligado a outra pessoa do Entra. */
    case Recusada;
}
