<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/** Abertura de SC (Forms 7dc95 a e7ca0): código e quantidade, rubrica, anexos obrigatórios, entrega e contábil. */
final class AberturaDeSc implements Caminho
{
    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::AberturaSc;
    }

    public function ler(Leitura $leitura): void
    {
        $leitura->texto('codigo_produto', true, 2000);
        $leitura->opcao('rubrica', Lista::Rubricas, true);
        DocumentosDoAnexo::ler($leitura, 'obrigatorios');
        DocumentosDoAnexo::lerOutros($leitura);
        EntregaEContabil::ler($leitura);
    }
}
