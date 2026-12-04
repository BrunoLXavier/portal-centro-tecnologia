<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

/** RN-ACH-02: tipos de marcação. A tarja cobre dados sensíveis: não tem número nem comentário. */
enum TipoMarcacao: string
{
    case Erro = 'erro';
    case Atencao = 'atencao';
    case Sugestao = 'sugestao';
    case Tarja = 'tarja';

    public function numerada(): bool
    {
        return $this !== self::Tarja;
    }
}
