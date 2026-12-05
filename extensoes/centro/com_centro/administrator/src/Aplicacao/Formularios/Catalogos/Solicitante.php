<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante as Regra;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;

/**
 * Bloco comum "Solicitante" (RN-55, RN-56), o primeiro de todos os formulários. O nome é "demandante" na visita e no
 * evento; o catálogo usa "nome" e o desenho de cada formulário traduz.
 */
final class Solicitante
{
    public const CHAVE = 'solicitante';
    private const TRAVA = 'COM_CENTRO_FORMULARIOS_TRAVA_SOLICITANTE';

    public static function catalogo(): Catalogo
    {
        return new Catalogo(self::CHAVE, 'COM_CENTRO_SITE_SOLICITANTE', [
            new BlocoDoCatalogo(self::CHAVE, 'COM_CENTRO_SITE_SOLICITANTE', [
                Campos::texto('nome', 'COM_CENTRO_PEDIDO_NOME', 150, true)->comTrava(self::TRAVA),
                Campos::escolha('unidade_id', 'COM_CENTRO_PEDIDO_UNIDADE', true)->comTrava(self::TRAVA),
                Campos::texto('unidade_nome', 'COM_CENTRO_SITE_UNIDADE_QUAL', 150, true)
                    ->dependenteDe('unidade_id', [Regra::OUTRA]),
                Campos::escolha('cargo_id', 'COM_CENTRO_PEDIDO_CARGO', true),
                Campos::texto('email', 'COM_CENTRO_PEDIDO_EMAIL', 150, true)->comTrava(self::TRAVA),
                Campos::texto('telefone', 'COM_CENTRO_PEDIDO_TELEFONE', 30),
            ]),
        ]);
    }
}
