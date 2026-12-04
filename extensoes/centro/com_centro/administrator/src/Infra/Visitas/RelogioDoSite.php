<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;

/** O contêiner roda em UTC (AGENTS.md, 15): a hora vem do fuso configurado no site, nunca do servidor. */
final class RelogioDoSite implements Relogio
{
    private readonly DateTimeZone $fuso;

    /** @param ?Closure(): DateTimeImmutable $instante para fixar o instante nos testes */
    public function __construct(string $fuso, private readonly ?Closure $instante = null)
    {
        $this->fuso = new DateTimeZone($fuso);
    }

    public function agora(): DateTimeImmutable
    {
        $instante = $this->instante === null ? new DateTimeImmutable('now') : ($this->instante)();

        return $instante->setTimezone($this->fuso);
    }
}
