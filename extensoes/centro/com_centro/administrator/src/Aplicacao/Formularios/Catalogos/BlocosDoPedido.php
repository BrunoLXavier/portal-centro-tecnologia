<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\PosicaoDoBloco;

/**
 * Os blocos que Pedir visita e Pedir evento desenham iguais (pedido_comum.xml). Cada formulário tem a sua configuração
 * deles: só Solicitante e Visitantes são comuns (RN-116).
 */
final class BlocosDoPedido
{
    public const TRAVA = 'COM_CENTRO_FORMULARIOS_TRAVA_AGENDA';

    public static function solicitante(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo(
            Solicitante::CHAVE,
            'COM_CENTRO_SITE_SOLICITANTE',
            [],
            PosicaoDoBloco::Primeiro,
            Solicitante::CHAVE
        );
    }

    public static function quando(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('quando', 'COM_CENTRO_PEDIDO_QUANDO', [
            Campos::data('inicio_em', 'COM_CENTRO_PEDIDO_COMECA')->comTrava(self::TRAVA),
            Campos::data('fim_em', 'COM_CENTRO_PEDIDO_TERMINA')->comTrava(self::TRAVA),
        ]);
    }

    public static function visitantes(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo(Visitantes::CHAVE, 'COM_CENTRO_VISITANTES', comum: Visitantes::CHAVE);
    }

    /**
     * RN-28: placas só com estacionamento. Os três dados contábeis (RN-137) dependem da alimentação, uma lista
     * editável: o caso de uso os fecha quando a escolhida não os pede.
     */
    public static function apoio(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('apoio', 'COM_CENTRO_PEDIDO_APOIO', [
            Campos::escolha('sala_id', 'COM_CENTRO_PEDIDO_SALA')->comTrava(self::TRAVA),
            Campos::numero('pessoas', 'COM_CENTRO_PEDIDO_PESSOAS', new Limites(minimo: 1, maximo: 65535), true),
            Campos::simNao('estacionamento', 'COM_CENTRO_PEDIDO_ESTACIONAMENTO'),
            Campos::textoLongo('placas', 'COM_CENTRO_PEDIDO_PLACAS', true)->comAjuda('COM_CENTRO_PEDIDO_PLACAS_DICA')
                ->dependenteDe('estacionamento', ['1']),
            Campos::escolha('alimentacao_id', 'COM_CENTRO_PEDIDO_ALIMENTACAO'),
            Campos::escolha('centro_custo', 'COM_CENTRO_PEDIDO_CENTRO_CUSTO', true)
                ->comAjuda('COM_CENTRO_PEDIDO_CENTRO_CUSTO_DICA'),
            Campos::texto('item_contabil', 'COM_CENTRO_PEDIDO_ITEM_CONTABIL', 100, true),
            Campos::texto('classe_valor', 'COM_CENTRO_PEDIDO_CLASSE_VALOR', 100, true),
        ]);
    }

    /** RN-48: a ciência dos prazos fica sempre no fim (RN-116). */
    public static function ciencia(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('ciencia', 'COM_CENTRO_PEDIDO_ANTES_DE_ENVIAR', [
            Campos::marcar('ciente', 'COM_CENTRO_PEDIDO_CIENTE')->comTrava(self::TRAVA),
        ], PosicaoDoBloco::Ultimo);
    }

    /** @return list<CampoDoCatalogo> "É de um projeto?", "Qual projeto?" e a iniciativa (RN-26, RN-27) */
    public static function projetoEIniciativa(): array
    {
        return [
            Campos::simNao('de_projeto', 'COM_CENTRO_PEDIDO_DE_PROJETO'),
            Campos::texto('projeto', 'COM_CENTRO_PEDIDO_PROJETO', 255, true)->dependenteDe('de_projeto', ['1']),
            Campos::escolha('iniciativa', 'COM_CENTRO_PEDIDO_INICIATIVA', true),
        ];
    }
}
