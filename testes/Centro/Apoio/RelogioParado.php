<?php

declare(strict_types=1);

namespace Testes\Centro\Apoio;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/** Relógio que sempre dá a mesma hora, no fuso do prédio. */
final class RelogioParado implements Relogio
{
    public function __construct(private readonly string $agora)
    {
    }

    public function agora(): DateTimeImmutable
    {
        return new DateTimeImmutable($this->agora, new \DateTimeZone('America/Sao_Paulo'));
    }
}
