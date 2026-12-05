<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;

/** Os campos de Viagens (RN-107, RN-111, RN-113), na ordem do Caminho Viagens. */
final class CaminhosDaViagem
{
    /** @return list<CampoDoCatalogo> o viajante, o adiantamento e o seguro */
    public static function viajante(): array
    {
        $seguro = ['1'];

        return [
            Campos::data('nascimento', self::rotulo('nascimento')),
            Campos::texto('rg', self::rotulo('rg'), 30, true),
            Campos::texto('cpf', self::rotulo('cpf'), 14, true),
            PedidoAdministrativo::desvio(Campos::simNao('adiantamento', self::rotulo('adiantamento'))),
            PedidoAdministrativo::anexo('formulario_adiantamento', 'ANEXO_ADIANTAMENTO', 1, false)
                ->dependenteDe('adiantamento', ['1']),
            CaminhosDoAdministrativo::desvio('seguro_viagem', TipoDeCampo::SimNao),
            Campos::texto('passaporte', self::rotulo('passaporte'), 30, true)->dependenteDe('seguro_viagem', $seguro),
            Campos::data('passaporte_validade', self::rotulo('passaporte_validade'))
                ->dependenteDe('seguro_viagem', $seguro),
            Campos::texto('telefone_contato', self::rotulo('telefone_contato'), 30, true)
                ->dependenteDe('seguro_viagem', $seguro),
            Campos::area('endereco', self::rotulo('endereco'), 500)->dependenteDe('seguro_viagem', $seguro),
        ];
    }

    /** @return list<CampoDoCatalogo> */
    public static function idaEVolta(): array
    {
        $comTrecho = ['aeroporto', 'rodoviario'];
        $outroTrajeto = ['0'];

        return [
            Campos::data('data_ida', self::rotulo('data_ida')),
            CaminhosDoAdministrativo::desvio('meio_ida', TipoDeCampo::Escolha),
            Campos::texto('origem_ida', self::rotulo('origem_ida'), 255, true)->dependenteDe('meio_ida', $comTrecho),
            Campos::texto('destino_ida', self::rotulo('destino_ida'), 255, true)->dependenteDe('meio_ida', $comTrecho),
            Campos::texto('horarios_ida', self::rotulo('horarios_ida'), 255, true)
                ->dependenteDe('meio_ida', $comTrecho),
            Campos::data('data_volta', self::rotulo('data_volta')),
            Campos::texto('horarios_volta', self::rotulo('horarios_volta'), 255, true),
            CaminhosDoAdministrativo::desvio('manter_trajeto', TipoDeCampo::SimNao),
            Campos::escolha('meio_volta', self::rotulo('meio_volta'), true)
                ->dependenteDe('manter_trajeto', $outroTrajeto),
            Campos::texto('origem_volta', self::rotulo('origem_volta'), 255, true)
                ->dependenteDe('manter_trajeto', $outroTrajeto),
            Campos::texto('destino_volta', self::rotulo('destino_volta'), 255, true)
                ->dependenteDe('manter_trajeto', $outroTrajeto),
        ];
    }

    /** @return list<CampoDoCatalogo> bagagem, locação, hotel, motivo, reembolso e anuência */
    public static function estadia(): array
    {
        return [
            Campos::simNao('bagagem', self::rotulo('bagagem'), true),
            CaminhosDoAdministrativo::desvio('locacao', TipoDeCampo::SimNao),
            Campos::texto('cnh', self::rotulo('cnh'), 30, true)->dependenteDe('locacao', ['1']),
            Campos::area('retirada_entrega', self::rotulo('retirada_entrega'), 2000)->dependenteDe('locacao', ['1']),
            PedidoAdministrativo::anexo('locacao_documentos', 'ANEXOS_LOCACAO', 4, true)
                ->comAjuda('COM_CENTRO_ADM_ANEXOS_LOCACAO_DICA')->dependenteDe('locacao', ['1']),
            Campos::area('hotel', self::rotulo('hotel'), 2000),
            Campos::area('motivo', self::rotulo('motivo'), 2000),
            CaminhosDoAdministrativo::desvio('reembolsavel_dn', TipoDeCampo::SimNao),
            PedidoAdministrativo::anexo('autorizacao_dn', 'ANEXO_DN', 1, true)->dependenteDe('reembolsavel_dn', ['1']),
            PedidoAdministrativo::anexo('anuencia_lider', 'ANEXO_ANUENCIA', 1, true),
        ];
    }

    private static function rotulo(string $campo): string
    {
        return PedidoAdministrativo::rotulo($campo);
    }
}
