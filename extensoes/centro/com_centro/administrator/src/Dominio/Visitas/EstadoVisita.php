<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

/** Estados de uma visita e as passagens permitidas entre eles (RN-10). */
enum EstadoVisita: string
{
    case Solicitada = 'solicitada';
    case Aprovada = 'aprovada';
    case Realizada = 'realizada';
    case Recusada = 'recusada';
    case Cancelada = 'cancelada';

    public function podeIrPara(self $destino): bool
    {
        return in_array($destino, match ($this) {
            self::Solicitada => [self::Aprovada, self::Recusada],
            self::Aprovada => [self::Realizada, self::Cancelada],
            self::Realizada, self::Recusada, self::Cancelada => [],
        }, true);
    }

    /** RN-17: só estas aparecem para quem lê o site. */
    public function ehPublico(): bool
    {
        return $this === self::Aprovada || $this === self::Realizada;
    }

    /** RN-14: só estas disputam a sala. */
    public function ocupaSala(): bool
    {
        return $this === self::Solicitada || $this === self::Aprovada;
    }

    /** RN-11: recusar ou cancelar pede um motivo da lista. */
    public function exigeMotivo(): bool
    {
        return $this === self::Recusada || $this === self::Cancelada;
    }
}
