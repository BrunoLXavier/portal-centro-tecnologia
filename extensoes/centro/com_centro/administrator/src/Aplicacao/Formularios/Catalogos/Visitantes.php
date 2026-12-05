<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;

/**
 * Bloco comum "Visitantes" de Pedir visita e Pedir evento (RN-98): os campos de cada cartão. A ciência dos visitantes
 * não entra: é exigida só quando há visitantes, uma regra do bloco, não um campo que se configura.
 */
final class Visitantes
{
    public const CHAVE = 'visitantes';
    private const TRAVA = 'COM_CENTRO_FORMULARIOS_TRAVA_VISITANTES';

    public static function catalogo(): Catalogo
    {
        return new Catalogo(self::CHAVE, 'COM_CENTRO_VISITANTES', [
            new BlocoDoCatalogo(self::CHAVE, 'COM_CENTRO_VISITANTES', [
                Campos::texto('nome', 'COM_CENTRO_VISITANTE_NOME', 150, true)->comTrava(self::TRAVA),
                Campos::texto('email', 'COM_CENTRO_VISITANTE_EMAIL', 150, true)->comTrava(self::TRAVA),
                Campos::texto('empresa', 'COM_CENTRO_VISITANTE_EMPRESA', 150),
                Campos::texto('cargo', 'COM_CENTRO_VISITANTE_CARGO', 150),
                Campos::texto('telefone', 'COM_CENTRO_VISITANTE_TELEFONE', 30),
                Campos::texto('cpf', 'COM_CENTRO_VISITANTE_CPF', 14),
                Campos::simNao('primeira_vez', 'COM_CENTRO_VISITANTE_PRIMEIRA_VEZ'),
            ]),
        ], null, Textos::doEmail(
            'resumo_do_dia',
            ['COM_CENTRO_SITE_AVISO_RECEPCAO_ASSUNTO', ['dia', 'visitantes']],
            ['COM_CENTRO_SITE_AVISO_RECEPCAO_TEXTO', ['visitantes', 'pedidos', 'link', 'dia']]
        ));
    }
}
