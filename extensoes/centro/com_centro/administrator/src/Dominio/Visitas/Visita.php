<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/** O que as regras da agenda precisam de uma visita: quando, onde e em que estado. */
final class Visita
{
    private ?int $motivoId = null;

    /**
     * @param ?int $salaId nulo é "Sem preferência"
     * @param list<Intervalo> $dias cada dia com o seu horário (RN-199); vazio vale o intervalo inteiro
     */
    public function __construct(
        public readonly ?int $id,
        public readonly Intervalo $intervalo,
        public readonly ?int $salaId,
        private EstadoVisita $estado,
        public readonly array $dias = [],
    ) {
    }

    /** @return list<Intervalo> os dias da visita; o intervalo inteiro quando ela não tem dias (RN-200) */
    public function dias(): array
    {
        return $this->dias === [] ? [$this->intervalo] : $this->dias;
    }

    /** RN-200: ocupa o instante só se ele cai num dos dias; as noites entre eles ficam livres. */
    public function sobrepoe(self $outra): bool
    {
        foreach ($this->dias() as $dia) {
            foreach ($outra->dias() as $outro) {
                if ($dia->sobrepoe($outro)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function contem(\DateTimeImmutable $instante): bool
    {
        return array_filter($this->dias(), static fn (Intervalo $dia): bool => $dia->contem($instante)) !== [];
    }

    /** O começo do primeiro dia que ainda não começou; nulo quando todos já começaram. */
    public function proximoInicioDepois(\DateTimeImmutable $instante): ?\DateTimeImmutable
    {
        foreach ($this->dias() as $dia) {
            if ($dia->inicio > $instante) {
                return $dia->inicio;
            }
        }

        return null;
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
