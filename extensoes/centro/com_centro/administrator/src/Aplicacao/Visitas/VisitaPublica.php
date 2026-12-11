<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\Intervalo;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;

/**
 * O que uma tela pública pode saber de um pedido (RN-17, RN-18): quando, quem visita, onde, se há conflito e, no
 * cartão aberto, tipo, objetivo, unidade solicitante, área de interesse e laboratórios; no evento, o nome e o
 * público. É o único tipo de pedido que sai para quem não entrou; nunca leva demandante, cargo, e-mail,
 * observações, placas, dados contábeis nem pessoas previstas.
 */
final readonly class VisitaPublica
{
    /**
     * @param ?string $sala nome e andar; nulo é "Sem preferência"
     * @param list<string> $organizacoes os nomes, um por linha no cartão aberto (chamado 66)
     * @param list<string> $laboratorios
     * @param list<string> $publicos
     * @param list<Intervalo> $dias cada dia com o seu horário (RN-200); vazio vale o intervalo inteiro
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
        public NaturezaPedido $natureza = NaturezaPedido::Visita,
        public string $nomeDoEvento = '',
        public string $areaDeInteresse = '',
        public array $laboratorios = [],
        public array $publicos = [],
        public array $dias = [],
    ) {
    }

    /** @return list<Intervalo> */
    public function dias(): array
    {
        return $this->dias === [] ? [$this->intervalo] : $this->dias;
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
            $this->natureza,
            $this->nomeDoEvento,
            $this->areaDeInteresse,
            $this->laboratorios,
            $this->publicos,
            $this->dias,
        );
    }

    /** RN-17: o evento aparece pelo nome; a visita, pelas organizações. */
    public function titulo(): string
    {
        return $this->natureza === NaturezaPedido::Evento ? $this->nomeDoEvento : $this->organizacao;
    }
}
