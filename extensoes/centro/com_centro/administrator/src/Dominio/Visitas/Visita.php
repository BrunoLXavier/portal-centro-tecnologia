<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/** O que as regras da agenda precisam de uma visita: quando, onde e em que estado. */
final class Visita
{
    private ?int $motivoId = null;

    /** @param ?int $salaId nulo é "Sem preferência" */
    public function __construct(
        public readonly ?int $id,
        public readonly Intervalo $intervalo,
        public readonly ?int $salaId,
        private EstadoVisita $estado,
    ) {
    }

    public function estado(): EstadoVisita
    {
        return $this->estado;
    }

    /** O motivo dado na última mudança para recusada ou cancelada. */
    public function motivoId(): ?int
    {
        return $this->motivoId;
    }

    /**
     * @throws TransicaoInvalida fora das passagens de RN-10
     * @throws MotivoObrigatorio ao recusar ou cancelar sem motivo (RN-11)
     */
    public function mudarEstado(EstadoVisita $destino, ?int $motivoId): void
    {
        if (!$this->estado->podeIrPara($destino)) {
            throw new TransicaoInvalida(
                "Uma visita {$this->estado->value} não pode passar a {$destino->value}."
            );
        }
        if ($destino->exigeMotivo() && ($motivoId ?? 0) <= 0) {
            throw new MotivoObrigatorio('Escolha o motivo da recusa ou do cancelamento.');
        }
        $this->estado = $destino;
        $this->motivoId = $destino->exigeMotivo() ? $motivoId : null;
    }
}
