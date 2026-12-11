<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Periodo;

/** A página inicial: o cartão "Agora / A seguir" (RN-19) e a agenda da semana (RN-20). */
final readonly class AgendaPublica
{
    /**
     * @param list<ItemDaAgenda> $visitas as da janela, em ordem de data e início
     * @param list<ItemDaAgenda> $diaDoProximo sem mais nada hoje, as do dia da próxima visita (RN-196)
     */
    public function __construct(
        public DateTimeImmutable $agora,
        public ?ItemDaAgenda $emAndamento,
        public ?ItemDaAgenda $aSeguir,
        public Periodo $periodo,
        public array $visitas,
        public array $diaDoProximo = [],
    ) {
    }
}
