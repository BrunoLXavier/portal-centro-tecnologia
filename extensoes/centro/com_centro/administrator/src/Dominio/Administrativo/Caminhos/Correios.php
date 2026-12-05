<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/**
 * Correios (Forms 222a1 a fdcb7): forma de envio (devolução pede a autorização de postagem), AR e seguro; com seguro,
 * valor do conteúdo e CEP; remetente, destinatário e descrição sempre, como no desvio do Forms para o malote.
 */
final class Correios implements Caminho
{
    public const FORMAS = ['sedex', 'sedex10', 'sedex12', 'pac', 'carta', 'devolucao'];

    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::Correios;
    }

    public function ler(Leitura $leitura): void
    {
        if ($leitura->escolha('forma_envio', self::FORMAS) === 'devolucao') {
            $leitura->texto('autorizacao_postagem', true, 50);
        }
        $leitura->simOuNao('com_ar');
        $comSeguro = $leitura->simOuNao('seguro') === true;
        if ($comSeguro) {
            $leitura->dinheiro('valor_conteudo');
        }
        Malote::lerEnvio($leitura);
        if ($comSeguro) {
            $leitura->texto('cep', true, 9);
        }
        $leitura->texto('descricao_item', true, 500);
    }
}
