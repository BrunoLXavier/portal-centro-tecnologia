<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\TetoDoServidor;

/** O que o servidor aceita em anexos agora, lido na hora (RN-118). */
interface TetoDoServidorAtual
{
    public function ler(): TetoDoServidor;
}
