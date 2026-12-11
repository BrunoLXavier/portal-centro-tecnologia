<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DateTimeImmutable;

/**
 * RN-19: o cartão da página inicial mostra a visita em andamento e a próxima a começar,
 * hoje ou, sem mais visitas no dia, na próxima data com visita.
 */
final readonly class AgoraASeguir
{
    private function __construct(public ?Visita $agora, public ?Visita $aSeguir)
    {
    }

    /** @param list<Visita> $publicas as que já podem aparecer no site; as outras são ignoradas */
    public static function calcular(array $publicas, DateTimeImmutable $agora): self
    {
        $emAndamento = null;
        $proxima = null;
        foreach ($publicas as $visita) {
            if (!$visita->estado()->ehPublico()) {
                continue;
            }
            if ($visita->contem($agora)) {
                $emAndamento = self::aPrimeira($emAndamento, $visita, $agora);
            } elseif ($visita->proximoInicioDepois($agora) !== null) {
                $proxima = self::aPrimeira($proxima, $visita, $agora);
            }
        }

        return new self($emAndamento, $proxima);
    }

    /** Pelo começo do dia que importa agora (RN-200): o dia em andamento ou o próximo dia da visita. */
    private static function aPrimeira(?Visita $atual, Visita $candidata, DateTimeImmutable $agora): Visita
    {
        $inicio = static fn (Visita $visita): DateTimeImmutable => $visita->proximoInicioDepois($agora)
            ?? $visita->intervalo->inicio;

        return $atual === null || $inicio($candidata) < $inicio($atual) ? $candidata : $atual;
    }
}
