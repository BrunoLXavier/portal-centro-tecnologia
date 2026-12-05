<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;

/** Os campos do pagamento FIRJAN SENAI (RN-107, RN-111): documento, forma de pagamento, despesa e fornecedor. */
final class CaminhosDoPagamento
{
    /** @return list<CampoDoCatalogo> */
    public static function firjan(): array
    {
        $bancarios = ['dados_bancarios'];

        return [
            Campos::escolha('tipo_documento', PedidoAdministrativo::rotulo('tipo_documento'), true),
            Campos::texto('numero_documento', PedidoAdministrativo::rotulo('numero_documento'), 100, true),
            Campos::escolha('controlados', PedidoAdministrativo::rotulo('controlados'), true),
            CaminhosDoAdministrativo::desvio('forma_pagamento', TipoDeCampo::Escolha),
            Campos::texto('banco', PedidoAdministrativo::rotulo('banco'), 50, true)
                ->dependenteDe('forma_pagamento', $bancarios),
            Campos::texto('agencia', PedidoAdministrativo::rotulo('agencia'), 20, true)
                ->dependenteDe('forma_pagamento', $bancarios),
            Campos::texto('conta', PedidoAdministrativo::rotulo('conta'), 30, true)
                ->dependenteDe('forma_pagamento', $bancarios),
            Campos::data('vencimento', PedidoAdministrativo::rotulo('vencimento'))
                ->dependenteDe('forma_pagamento', ['boleto']),
            Campos::escolha('rubrica', PedidoAdministrativo::rotulo('rubrica'), true),
            CaminhosDoAdministrativo::desvio('tipo_despesa', TipoDeCampo::Escolha),
        ];
    }

    /** @return list<CampoDoCatalogo> os números e anexos de cada tipo de despesa, e o problema com o fornecedor */
    public static function despesa(): array
    {
        $numeros = [
            'codigo_produto_servico' => 'compra_direta',
            'numero_pedido_compras' => 'pedido_compras',
            'numero_pedido_contrato' => 'contrato_locacao',
        ];
        $campos = [];
        foreach ($numeros as $chave => $despesa) {
            $campos[] = Campos::texto($chave, PedidoAdministrativo::rotulo($chave), 100, true)
                ->dependenteDe('tipo_despesa', [$despesa]);
        }

        return [
            ...$campos,
            PedidoAdministrativo::anexo('nf_danfe', 'ANEXOS_NF_DANFE', 10, true)
                ->dependenteDe('tipo_despesa', array_values($numeros)),
            Campos::simNao('contabeis_no_documento', PedidoAdministrativo::rotulo('contabeis_no_documento'), true)
                ->dependenteDe('tipo_despesa', ['ci_boletos']),
            PedidoAdministrativo::anexo('ci_documentos', 'ANEXOS_CI', 10, true)
                ->dependenteDe('tipo_despesa', ['ci_boletos']),
            Campos::texto('numero_pedido_rpci', PedidoAdministrativo::rotulo('numero_pedido_rpci'), 100, true)
                ->dependenteDe('tipo_despesa', ['rpci']),
            PedidoAdministrativo::anexo('rpci', 'ANEXOS_RPCI', 10, true)->dependenteDe('tipo_despesa', ['rpci']),
            CaminhosDoAdministrativo::desvio('problema_fornecedor', TipoDeCampo::SimNao)
                ->dependenteDe('cnpj', ['firjan_senai']),
            Campos::area('problema_descricao', PedidoAdministrativo::rotulo('problema_descricao'), 2000)
                ->dependenteDe('problema_fornecedor', ['1']),
        ];
    }
}
