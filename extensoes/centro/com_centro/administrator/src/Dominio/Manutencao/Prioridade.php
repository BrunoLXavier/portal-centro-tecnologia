<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Manutencao;

/** Prioridade do pedido de manutenção (RN-58), com o prazo de primeiro atendimento escrito na tela. */
enum Prioridade: string
{
    case Baixa = 'baixa';
    case Media = 'media';
    case Alta = 'alta';
    case Urgente = 'urgente';

    /** RF-14: Urgente primeiro na lista do painel. */
    public function ordem(): int
    {
        return match ($this) {
            self::Urgente => 0,
            self::Alta => 1,
            self::Media => 2,
            self::Baixa => 3,
        };
    }

    /** "Por que é urgente?" aparece só em Alta e Urgente. */
    public function pedeJustificativa(): bool
    {
        return $this === self::Alta || $this === self::Urgente;
    }

    /** Em Urgente, a justificativa é obrigatória. */
    public function exigeJustificativa(): bool
    {
        return $this === self::Urgente;
    }
}
