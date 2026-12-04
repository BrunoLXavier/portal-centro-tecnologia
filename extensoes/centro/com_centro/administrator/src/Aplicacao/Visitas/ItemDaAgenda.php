<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** Uma visita na agenda pública: o que se pode mostrar (RN-18), se já terminou e se disputa a sala (RN-17). */
final readonly class ItemDaAgenda
{
    /** @param ?string $conflitoAs HH:MM do início da outra visita aprovada na mesma sala; nulo sem conflito */
    public function __construct(
        public VisitaPublica $visita,
        public bool $realizada,
        public ?string $conflitoAs,
    ) {
    }
}
