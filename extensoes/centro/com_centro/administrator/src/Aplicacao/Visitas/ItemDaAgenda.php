<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\PedacoDoDia;

/**
 * Um pedido na agenda pública: o que se pode mostrar (RN-18), se já terminou e se disputa a sala (RN-17). Na
 * agenda da semana, cada dia que o pedido toca é um item, com o seu pedaço (RN-20).
 */
final readonly class ItemDaAgenda
{
    /**
     * @param ?string $conflitoAs HH:MM do início da outra visita aprovada na mesma sala; nulo sem conflito
     * @param ?PedacoDoDia $pedaco o dia deste item na agenda da semana; nulo no cartão "Agora / A seguir"
     */
    public function __construct(
        public VisitaPublica $visita,
        public bool $realizada,
        public ?string $conflitoAs,
        public ?PedacoDoDia $pedaco = null,
    ) {
    }

    public function comPedaco(PedacoDoDia $pedaco): self
    {
        return new self($this->visita, $this->realizada, $this->conflitoAs, $pedaco);
    }
}
