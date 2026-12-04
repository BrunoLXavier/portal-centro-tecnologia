<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;

/**
 * RN-20: a parte de um pedido que cai num dia da agenda. Um pedido de quinta 9h a segunda 12h toca cinco dias;
 * a semana mostra só os que estão na janela, e a marca "Nº dia de N" conta os dias do calendário.
 */
final readonly class PedacoDoDia
{
    private const SEXTA = 5;

    private function __construct(
        public DateTimeImmutable $dia,
        public DateTimeImmutable $inicio,
        public DateTimeImmutable $fim,
        public int $numero,
        public int $totalDeDias,
    ) {
    }

    /** @return list<self> os pedaços dentro da janela, em ordem de dia */
    public static function doIntervalo(Intervalo $intervalo, Periodo $janela): array
    {
        $primeiro = $intervalo->inicio->setTime(0, 0);
        // O fim não faz parte do intervalo: um pedido que termina à meia-noite não toca o dia seguinte.
        $ultimo = $intervalo->fim->modify('-1 second')->setTime(0, 0);
        $total = (int) $primeiro->diff($ultimo)->days + 1;
        $pedacos = [];
        for ($numero = 1, $dia = $primeiro; $dia <= $ultimo; $numero++, $dia = $dia->modify('+1 day')) {
            if (!self::naJanela($dia, $janela)) {
                continue;
            }
            $pedacos[] = new self(
                $dia,
                max($intervalo->inicio, $dia),
                min($intervalo->fim, $dia->modify('+1 day')),
                $numero,
                $total,
            );
        }

        return $pedacos;
    }

    public function ehPrimeiro(): bool
    {
        return $this->numero === 1;
    }

    public function ehUltimo(): bool
    {
        return $this->numero === $this->totalDeDias;
    }

    /** A agenda mostra de segunda a sexta (RN-20); a janela de duas semanas tem um fim de semana no meio. */
    private static function naJanela(DateTimeImmutable $dia, Periodo $janela): bool
    {
        $data = $dia->format('Y-m-d');

        return (int) $dia->format('N') <= self::SEXTA
            && $data >= $janela->primeiroDia->format('Y-m-d')
            && $data <= $janela->ultimoDia->format('Y-m-d');
    }
}
