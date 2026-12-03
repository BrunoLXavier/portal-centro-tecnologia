<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Noticias;

/** RN-32: a pauta só vai para "Não publicada" com o motivo escolhido na lista, que o autor vê. */
final class RegraDoMotivo
{
    public const ESTAGIO_NAO_PUBLICADA = 'Não publicada';
    public const SEM_MOTIVO = 'sem_motivo';

    /** @return list<string> */
    public static function violacoes(string $estagioDestino, ?int $motivoId): array
    {
        $exige = $estagioDestino === self::ESTAGIO_NAO_PUBLICADA;

        return $exige && ($motivoId === null || $motivoId <= 0) ? [self::SEM_MOTIVO] : [];
    }
}
