<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;

/**
 * O que uma tela pública pode saber de uma visita (RN-17, RN-18): quando, quem visita, onde, se há conflito e, no
 * cartão aberto, tipo, objetivo e unidade solicitante. É o único tipo de visita que sai para quem não entrou; nunca
 * leva demandante, cargo, e-mail nem observações.
 */
final readonly class VisitaPublica
{
    /**
     * @param ?string $sala nome e andar; nulo é "Sem preferência"
     * @param list<string> $organizacoes os nomes, um por linha no cartão aberto (chamado 66)
     */
    public function __construct(
        public Intervalo $intervalo,
        public string $organizacao,
        public ?string $sala,
        public bool $conflito,
        public array $organizacoes = [],
        public string $tipo = '',
        public string $objetivo = '',
        public string $unidade = '',
    ) {
    }

    public function comConflito(): self
    {
        return new self(
            $this->intervalo,
            $this->organizacao,
            $this->sala,
            true,
            $this->organizacoes,
            $this->tipo,
            $this->objetivo,
            $this->unidade,
        );
    }
}
