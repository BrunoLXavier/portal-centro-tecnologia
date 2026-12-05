<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\Pagamentos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TipoDeCampo;

/**
 * Os blocos dos caminhos com mais desvios (Correios, Pagamentos e Viagens), na ordem em que o Caminho de cada um lê
 * os campos. Cada campo de desvio depende da pergunta que o abre (RN-117).
 */
final class CaminhosDoAdministrativo
{
    /** @return list<CampoDoCatalogo> remetente, destinatário e descrição, como o malote */
    public static function envio(): array
    {
        return [
            Campos::texto('remetente', PedidoAdministrativo::rotulo('remetente'), 255, true),
            Campos::texto('destinatario', PedidoAdministrativo::rotulo('destinatario'), 255, true),
            Campos::area('descricao_item', PedidoAdministrativo::rotulo('descricao_item'), 500),
        ];
    }

    public static function correios(): BlocoDoCatalogo
    {
        [$remetente, $destinatario, $descricao] = self::envio();

        return PedidoAdministrativo::tipo(TipoAdministrativo::Correios, [
            self::desvio('forma_envio', TipoDeCampo::Escolha),
            Campos::texto('autorizacao_postagem', 'COM_CENTRO_ADM_AUTORIZACAO', 50, true)
                ->dependenteDe('forma_envio', ['devolucao']),
            Campos::simNao('com_ar', PedidoAdministrativo::rotulo('com_ar'), true),
            self::desvio('seguro', TipoDeCampo::SimNao),
            Campos::texto('valor_conteudo', PedidoAdministrativo::rotulo('valor_conteudo'), 30, true)
                ->dependenteDe('seguro', ['1']),
            $remetente,
            $destinatario,
            Campos::texto('cep', PedidoAdministrativo::rotulo('cep'), 9, true)->dependenteDe('seguro', ['1']),
            $descricao,
        ]);
    }

    public static function pagamentos(): BlocoDoCatalogo
    {
        $cetiqt = ['senai_cetiqt'];
        $firjan = ['firjan_senai'];
        $campos = [
            self::desvio('cnpj', TipoDeCampo::Escolha),
            self::desvio('tipo_pagamento', TipoDeCampo::Escolha)->dependenteDe('cnpj', $cetiqt),
        ];
        foreach (Pagamentos::TIPOS_CETIQT as $tipo => $arquivos) {
            $campos = [
                ...$campos,
                ...PedidoAdministrativo::documentos('anexos_' . $tipo, $arquivos, true, ['tipo_pagamento', [$tipo]]),
            ];
        }
        $comFirjan = static fn (CampoDoCatalogo $campo): CampoDoCatalogo => $campo->dependenteDe('cnpj', $firjan);
        $campos = [
            ...$campos,
            Campos::texto('cr_projeto', PedidoAdministrativo::rotulo('cr_projeto'), 100, true)
                ->dependenteDe('cnpj', $cetiqt),
            Campos::area('observacoes', PedidoAdministrativo::rotulo('observacoes'), 2000, false)
                ->dependenteDe('cnpj', $cetiqt),
            ...array_map($comFirjan, CaminhosDoPagamento::firjan()),
        ];

        $campos = [
            ...$campos,
            ...CaminhosDoPagamento::despesa(),
            PedidoAdministrativo::outros()->dependenteDe('cnpj', Pagamentos::CNPJS),
        ];

        return PedidoAdministrativo::tipo(TipoAdministrativo::Pagamentos, $campos);
    }

    public static function viagens(): BlocoDoCatalogo
    {
        return PedidoAdministrativo::tipo(TipoAdministrativo::Viagens, [
            ...CaminhosDaViagem::viajante(),
            ...CaminhosDaViagem::idaEVolta(),
            ...CaminhosDaViagem::estadia(),
        ]);
    }

    public static function desvio(string $chave, TipoDeCampo $tipo): CampoDoCatalogo
    {
        $campo = $tipo === TipoDeCampo::SimNao
            ? Campos::simNao($chave, PedidoAdministrativo::rotulo($chave), true)
            : Campos::escolha($chave, PedidoAdministrativo::rotulo($chave), true);

        return PedidoAdministrativo::desvio($campo);
    }
}
