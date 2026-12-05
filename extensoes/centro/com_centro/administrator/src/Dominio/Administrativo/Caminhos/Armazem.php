<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/** Armazém, SA/almoxarifado (Forms f5913 e 48358): código e quantidade, de acordo e orçamento, entrega e contábil. */
final class Armazem implements Caminho
{
    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::Armazem;
    }

    public function ler(Leitura $leitura): void
    {
        self::lerItem($leitura);
    }

    /** O trecho que a compra direta repete depois do link de referência. */
    public static function lerItem(Leitura $leitura): void
    {
        $leitura->texto('codigo_produto', true, 2000);
        DocumentosDoAnexo::ler($leitura, 'de_acordo', 4);
        DocumentosDoAnexo::lerOutros($leitura);
        EntregaEContabil::ler($leitura);
    }
}
