<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/** Compra direta, até R$ 920 (Forms 1d604): o link de referência e, depois, o mesmo trecho do armazém. */
final class CompraDireta implements Caminho
{
    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::CompraDireta;
    }

    public function ler(Leitura $leitura): void
    {
        $leitura->texto('link_referencia', true, 2000);
        Armazem::lerItem($leitura);
    }
}
