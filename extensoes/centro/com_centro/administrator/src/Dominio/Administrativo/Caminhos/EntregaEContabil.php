<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/**
 * O bloco "Entrega e dados contábeis" (RN-107, minha decisão no mockup): local de entrega (lista com "Outro"), centro
 * de custo, item contábil e classe de valor, obrigatórios, e observações, como o fecho do Forms. Pagamentos,
 * prestação de contas e viagens entram no fecho depois do local de entrega (Forms 81eff).
 */
final class EntregaEContabil
{
    /** O bloco do formulário, configurado uma vez para todos os tipos que o usam (RN-116). */
    public const BLOCO = 'entrega';

    /** Os dados contábeis e as listas deles (RN-148). */
    public const CONTABEIS = [
        'centro_custo' => Lista::CentrosCusto,
        'item_contabil' => Lista::ItensContabeis,
        'classe_valor' => Lista::ClassesValor,
    ];

    private const OBSERVACOES_MAXIMO = 2000;

    private const CONTABIL_MAXIMO = 100;

    public static function ler(Leitura $leitura): void
    {
        $tipo = $leitura->noBloco(self::BLOCO);
        $leitura->opcao('local_entrega', Lista::LocaisEntrega, true);
        self::contabil($leitura);
        $leitura->noBloco($tipo);
    }

    public static function lerContabil(Leitura $leitura): void
    {
        $tipo = $leitura->noBloco(self::BLOCO);
        self::contabil($leitura);
        $leitura->noBloco($tipo);
    }

    /** RN-137, RN-148: cada dado contábil é uma opção da lista, com "Outro"; com a lista vazia, o texto digitado. */
    private static function contabil(Leitura $leitura): void
    {
        foreach (self::CONTABEIS as $nome => $lista) {
            if ($leitura->temOpcoes($lista)) {
                $leitura->opcao($nome, $lista, true);
            } else {
                $leitura->texto($nome, true, self::CONTABIL_MAXIMO);
            }
        }
        $leitura->texto('observacoes', false, self::OBSERVACOES_MAXIMO);
    }
}
