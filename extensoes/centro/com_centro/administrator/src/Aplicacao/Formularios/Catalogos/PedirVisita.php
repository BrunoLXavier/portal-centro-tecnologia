<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;

/** Pedir visita (RF-12, RN-26), na ordem do leiaute site/tmpl/pedido/default.php. */
final class PedirVisita
{
    public const CHAVE = 'visita';

    public static function catalogo(): Catalogo
    {
        return new Catalogo(self::CHAVE, 'COM_CENTRO_PEDIDO_TITULO', [
            BlocosDoPedido::solicitante(),
            BlocosDoPedido::quando(),
            self::aVisita(),
            self::organizacoes(),
            BlocosDoPedido::previstos(),
            BlocosDoPedido::visitantes(),
            BlocosDoPedido::espaco(
                Campos::escolha('laboratorios', 'COM_CENTRO_PEDIDO_LABORATORIOS')
                    ->comAjuda('COM_CENTRO_PEDIDO_LABORATORIOS_DICA')
            ),
            BlocosDoPedido::apoio(),
            BlocosDoPedido::ciencia(),
        ], 'index.php?option=com_centro&view=pedido', [
            ...Textos::daPagina(
                ['COM_CENTRO_PEDIDO_TITULO', null, 'COM_CENTRO_CARTAO_VISITA'],
                ['COM_CENTRO_ENVIADO_TITULO', 'COM_CENTRO_ENVIADO_RESPOSTA', ['email']]
            ),
            ...Textos::faixasDoPrazo('COM_CENTRO_PEDIDO_PRAZO_VISITA'),
        ]);
    }

    /** RN-183: Tipo, Objetivo, Setor de interesse, Iniciativa e Projeto. */
    private static function aVisita(): BlocoDoCatalogo
    {
        [$deProjeto, $projeto, $iniciativa] = BlocosDoPedido::projetoEIniciativa();

        return new BlocoDoCatalogo('a_visita', 'COM_CENTRO_PEDIDO_A_VISITA', [
            Campos::escolha('tipo_id', 'COM_CENTRO_PEDIDO_TIPO', true)->comTrava(BlocosDoPedido::TRAVA),
            Campos::escolha('objetivo_id', 'COM_CENTRO_PEDIDO_OBJETIVO', true),
            Campos::texto('objetivo_texto', 'COM_CENTRO_PEDIDO_OBJETIVO_TEXTO', 150, true)
                ->dependenteDe('objetivo_id', [(string) PedidoDeVisita::NAO_ESTA_NA_LISTA]),
            Campos::escolha('area_interesse_id', 'COM_CENTRO_PEDIDO_AREA_INTERESSE', true),
            $iniciativa,
            $deProjeto,
            $projeto,
        ]);
    }

    /** RN-181, RN-183: de onde vêm os visitantes. */
    private static function organizacoes(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('organizacoes', 'COM_CENTRO_PEDIDO_ORGANIZACOES_BLOCO', [
            Campos::escolha('organizacoes', 'COM_CENTRO_PEDIDO_ORGANIZACOES'),
            Campos::textoLongo('organizacoes_texto', 'COM_CENTRO_PEDIDO_ORGANIZACOES_TEXTO')
                ->comAjuda('COM_CENTRO_PEDIDO_ORGANIZACOES_DICA'),
            Campos::escolha('procedencia', 'COM_CENTRO_PEDIDO_PROCEDENCIA', true),
        ]);
    }
}
