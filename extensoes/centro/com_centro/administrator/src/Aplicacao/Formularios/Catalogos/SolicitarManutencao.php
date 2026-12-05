<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;

/** Solicitar manutenção (RN-57, RN-58), na ordem do leiaute site/tmpl/manutencao/default.php. */
final class SolicitarManutencao
{
    public const CHAVE = 'manutencao';
    private const TRAVA = 'COM_CENTRO_FORMULARIOS_TRAVA_MANUTENCAO';

    public static function catalogo(): Catalogo
    {
        $pedemJustificativa = array_values(array_map(
            static fn (Prioridade $prioridade): string => $prioridade->value,
            array_filter(Prioridade::cases(), static fn (Prioridade $p): bool => $p->pedeJustificativa())
        ));

        return new Catalogo(self::CHAVE, 'COM_CENTRO_SITE_MANUTENCAO_TITULO', [
            BlocosDoPedido::solicitante(),
            new BlocoDoCatalogo('o_pedido', 'COM_CENTRO_SITE_MANUTENCAO_O_PEDIDO', [
                Campos::escolha('tipo', 'COM_CENTRO_SITE_MANUTENCAO_TIPO', true)->comTrava(self::TRAVA),
                Campos::areaAte('descricao', 'COM_CENTRO_SITE_MANUTENCAO_DESCRICAO', 5000, true)->comTrava(self::TRAVA),
                Campos::texto('equipamento', 'COM_CENTRO_SITE_MANUTENCAO_EQUIPAMENTO', 255)
                    ->comAjuda('COM_CENTRO_SITE_MANUTENCAO_EQUIPAMENTO_DICA'),
            ]),
            new BlocoDoCatalogo('prioridade', 'COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE', [
                Campos::escolha('prioridade', 'COM_CENTRO_SITE_MANUTENCAO_NIVEL', true),
                Campos::areaAte('justificativa', 'COM_CENTRO_SITE_MANUTENCAO_JUSTIFICATIVA', 5000, true)
                    ->comAjuda('COM_CENTRO_SITE_MANUTENCAO_JUSTIFICATIVA_DICA')
                    ->dependenteDe('prioridade', $pedemJustificativa),
            ]),
        ], 'index.php?option=com_centro&view=manutencao', [
            ...Textos::daPagina(
                [
                    'COM_CENTRO_SITE_MANUTENCAO_TITULO',
                    'COM_CENTRO_SITE_MANUTENCAO_PARA_QUE',
                    'COM_CENTRO_CARTAO_MANUTENCAO',
                ],
                ['COM_CENTRO_SITE_MANUTENCAO_ENVIADO_TITULO', 'COM_CENTRO_SITE_MANUTENCAO_AVISADA']
            ),
            ...Textos::doEmail(
                'pedido_novo',
                ['COM_CENTRO_SITE_AVISO_MANUTENCAO_ASSUNTO', ['numero', 'prioridade', 'tipo']],
                ['COM_CENTRO_SITE_AVISO_MANUTENCAO_TEXTO', ['tipo', 'prioridade', 'unidade', 'link']]
            ),
        ]);
    }
}
