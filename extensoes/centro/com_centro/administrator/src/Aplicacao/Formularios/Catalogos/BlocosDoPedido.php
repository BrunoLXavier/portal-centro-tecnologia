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

    /** RN-184: a data, as horas de início e fim e, quando termina noutro dia, a data do fim. */
    public static function quando(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('quando', 'COM_CENTRO_PEDIDO_QUANDO', [
            Campos::data('data', 'COM_CENTRO_PEDIDO_DATA')->comTrava(self::TRAVA),
            Campos::escolha('hora_inicio', 'COM_CENTRO_PEDIDO_COMECA', true)->comTrava(self::TRAVA),
            Campos::escolha('hora_fim', 'COM_CENTRO_PEDIDO_TERMINA', true)->comTrava(self::TRAVA),
            Campos::marcar('outro_dia', 'COM_CENTRO_PEDIDO_OUTRO_DIA', false)->comTrava(self::TRAVA),
            Campos::data('data_fim', 'COM_CENTRO_PEDIDO_DATA_FIM')->comTrava(self::TRAVA)
                ->dependenteDe('outro_dia', ['1']),
        ]);
    }

    public static function visitantes(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo(Visitantes::CHAVE, 'COM_CENTRO_VISITANTES', comum: Visitantes::CHAVE);
    }

    /**
     * RN-183: "Pessoas previstas" fica no começo do bloco Visitantes, que é comum (RN-116); este bloco só guarda a
     * configuração do campo, e o leiaute dos visitantes o desenha. A ordem dele entre os blocos não muda a tela.
     */
    public static function previstos(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('previstos', 'COM_CENTRO_PEDIDO_PESSOAS', [
            Campos::numero('pessoas', 'COM_CENTRO_PEDIDO_PESSOAS', new Limites(minimo: 1, maximo: 65535), true),
        ]);
    }

    /** RN-183: a sala e, na visita, os laboratórios. */
    public static function espaco(CampoDoCatalogo ...$depois): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('espaco', 'COM_CENTRO_PEDIDO_ESPACO', [
            Campos::escolha('sala_id', 'COM_CENTRO_PEDIDO_SALA')->comTrava(self::TRAVA),
            ...array_values($depois),
        ]);
    }

    /**
     * RN-28: placas só com estacionamento. Os três dados contábeis (RN-137) dependem da alimentação, uma lista
     * editável: o caso de uso os fecha quando a escolhida não os pede.
     */
    public static function apoio(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo('apoio', 'COM_CENTRO_PEDIDO_APOIO', [
            Campos::simNao('estacionamento', 'COM_CENTRO_PEDIDO_ESTACIONAMENTO'),
            Campos::textoLongo('placas', 'COM_CENTRO_PEDIDO_PLACAS', true)->comAjuda('COM_CENTRO_PEDIDO_PLACAS_DICA')
                ->dependenteDe('estacionamento', ['1']),
            Campos::escolha('alimentacao_id', 'COM_CENTRO_PEDIDO_ALIMENTACAO'),
            Campos::escolha('centro_custo', 'COM_CENTRO_PEDIDO_CENTRO_CUSTO', true)
                ->comAjuda('COM_CENTRO_PEDIDO_CENTRO_CUSTO_DICA'),
            Campos::escolha('item_contabil', 'COM_CENTRO_PEDIDO_ITEM_CONTABIL', true),
            Campos::escolha('classe_valor', 'COM_CENTRO_PEDIDO_CLASSE_VALOR', true),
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
