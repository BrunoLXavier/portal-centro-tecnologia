<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;

/** A hora do prédio, sempre em America/Sao_Paulo, nunca a do servidor (plano, ponto de atenção 1). */
interface Relogio
{
    public function agora(): DateTimeImmutable;
}
