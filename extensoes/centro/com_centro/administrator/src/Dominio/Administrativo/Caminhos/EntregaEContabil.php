<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/**
 * O bloco "Entrega e dados contábeis" (RN-107, minha decisão no mockup): local de entrega (lista com "Outro"), centro
 * de custo, item contábil e classe de valor, obrigatórios, e observações, como o fecho do Forms.
 */
final class EntregaEContabil
{
    private const OBSERVACOES_MAXIMO = 2000;

    public static function ler(Leitura $leitura): void
    {
        $leitura->opcao('local_entrega', Lista::LocaisEntrega, true);
        $leitura->opcao('centro_custo', Lista::CentrosCusto);
        $leitura->texto('item_contabil', true, 100);
        $leitura->texto('classe_valor', true, 100);
        $leitura->texto('observacoes', false, self::OBSERVACOES_MAXIMO);
    }
}
