<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/**
 * Cadastro de produto (Forms 893d0 a ef8cd): o tipo de cadastro; material de consumo pede unidade de medida e link de
 * comercialização; todos pedem a descrição, até 250 caracteres, e aceitam MAT-15 ou orçamento.
 */
final class CadastroDeProduto implements Caminho
{
    public const TIPOS = ['consumo', 'servico', 'investimento'];

    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::CadastroProduto;
    }

    public function ler(Leitura $leitura): void
    {
        if ($leitura->escolha('tipo_cadastro', self::TIPOS) === 'consumo') {
            $leitura->texto('unidade_medida', true, 500);
            $leitura->texto('link_comercializacao', true, 2000);
        }
        $leitura->texto('descricao', true, 250);
        $leitura->anexo('mat15_orcamento', 10, false);
        $leitura->texto('observacoes', false, 2000);
    }
}
