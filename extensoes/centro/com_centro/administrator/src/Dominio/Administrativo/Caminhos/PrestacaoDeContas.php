<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/**
 * Prestação de contas (Forms 81cea a 56a4b): houve adiantamento, FIN-007/016 assinada, comprovantes (obrigatórios),
 * autenticação dos comprovantes e o fecho contábil.
 */
final class PrestacaoDeContas implements Caminho
{
    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::PrestacaoContas;
    }

    public function ler(Leitura $leitura): void
    {
        $leitura->simOuNao('houve_adiantamento', false);
        $leitura->anexo('fin007', 10, false);
        $leitura->anexo('comprovantes');
        $leitura->anexo('autenticacao', 10, false);
        EntregaEContabil::lerContabil($leitura);
    }
}
