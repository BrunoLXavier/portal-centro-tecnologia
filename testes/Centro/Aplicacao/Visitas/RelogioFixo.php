<?php

declare(strict_types=1);

namespace Testes\Centro\Aplicacao\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

final class RelogioFixo implements Relogio
{
    public DateTimeImmutable $agora;

    public function __construct(string $instanteLocal)
    {
        $this->agora = new DateTimeImmutable($instanteLocal, new DateTimeZone('America/Sao_Paulo'));
    }

    public function agora(): DateTimeImmutable
    {
        return $this->agora;
    }

    public function avancar(string $quanto): void
    {
        $this->agora = $this->agora->modify($quanto);
    }
}
