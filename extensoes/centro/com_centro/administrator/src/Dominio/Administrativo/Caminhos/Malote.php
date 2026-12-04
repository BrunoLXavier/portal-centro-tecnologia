<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/** Malote (Forms 614c0, 81b64 e fdcb7): remetente, destinatário e breve descrição do item. */
final class Malote implements Caminho
{
    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::Malote;
    }

    public function ler(Leitura $leitura): void
    {
        self::lerEnvio($leitura);
        $leitura->texto('descricao_item', true, 500);
    }

    public static function lerEnvio(Leitura $leitura): void
    {
        $leitura->texto('remetente', true, 255);
        $leitura->texto('destinatario', true, 255);
    }
}
