<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminho;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Leitura;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;

/**
 * Pagamentos (Forms 0a5d1 a d0330). SENAI CETIQT: tipo de pagamento com os anexos dele, CR do projeto e
 * observações. FIRJAN SENAI: documento, controlados, forma de pagamento (dados bancários, cifrados, ou boleto com
 * vencimento), rubrica, tipo de despesa com os seus anexos, problema com o fornecedor e o fecho contábil.
 */
final class Pagamentos implements Caminho
{
    public const CNPJS = ['firjan_senai', 'senai_cetiqt'];
    public const TIPOS_CETIQT = ['notas_fiscais' => 4, 'reembolsos' => 10, 'taxas' => 10];
    public const DOCUMENTOS = ['servico', 'material', 'taxas_boletos_ci', 'rpci'];
    public const CONTROLADOS = ['policia_federal', 'exercito', 'nao_se_aplica'];
    public const FORMAS = ['dados_bancarios', 'boleto'];
    public const DESPESAS = ['compra_direta', 'pedido_compras', 'contrato_locacao', 'ci_boletos', 'rpci'];

    /** Tipo de despesa que pede um número antes da NF/Danfe (Forms 957f8, 4c1a2 e 56b0a). */
    private const NUMERO_DA_DESPESA = [
        'compra_direta' => 'codigo_produto_servico',
        'pedido_compras' => 'numero_pedido_compras',
        'contrato_locacao' => 'numero_pedido_contrato',
    ];

    public function tipo(): TipoAdministrativo
    {
        return TipoAdministrativo::Pagamentos;
    }

    public function ler(Leitura $leitura): void
    {
        $cnpj = $leitura->escolha('cnpj', self::CNPJS);
        if ($cnpj === 'senai_cetiqt') {
            self::lerCetiqt($leitura);
        } elseif ($cnpj === 'firjan_senai') {
            self::lerFirjan($leitura);
        }
        if ($cnpj !== '') {
            DocumentosDoAnexo::lerOutros($leitura);
        }
    }

    private static function lerCetiqt(Leitura $leitura): void
    {
        $tipo = $leitura->escolha('tipo_pagamento', array_keys(self::TIPOS_CETIQT));
        if ($tipo !== '') {
            DocumentosDoAnexo::ler($leitura, 'anexos_' . $tipo, self::TIPOS_CETIQT[$tipo]);
        }
        $leitura->texto('cr_projeto', true, 100);
        $leitura->texto('observacoes', false, 2000);
    }

    private static function lerFirjan(Leitura $leitura): void
    {
        $leitura->escolha('tipo_documento', self::DOCUMENTOS);
        $leitura->texto('numero_documento', true, 100);
        $leitura->escolha('controlados', self::CONTROLADOS);
        $forma = $leitura->escolha('forma_pagamento', self::FORMAS);
        if ($forma === 'dados_bancarios') {
            // RN-107 e RN-111: banco, agência e conta em três campos, cifrados um a um.
            $leitura->texto('banco', true, 50, true);
            $leitura->texto('agencia', true, 20, true);
            $leitura->texto('conta', true, 30, true);
        } elseif ($forma === 'boleto') {
            $leitura->data('vencimento');
        }
        $leitura->opcao('rubrica', Lista::Rubricas, true);
        self::lerDespesa($leitura, $leitura->escolha('tipo_despesa', self::DESPESAS));
        if ($leitura->simOuNao('problema_fornecedor') === true) {
            $leitura->texto('problema_descricao', true, 2000);
        }
        EntregaEContabil::lerContabil($leitura);
    }

    private static function lerDespesa(Leitura $leitura, string $despesa): void
    {
        if (isset(self::NUMERO_DA_DESPESA[$despesa])) {
            $leitura->texto(self::NUMERO_DA_DESPESA[$despesa], true, 100);
            DocumentosDoAnexo::ler($leitura, 'nf_danfe');
        } elseif ($despesa === 'ci_boletos') {
            $leitura->simOuNao('contabeis_no_documento');
            $leitura->anexo('ci_documentos');
        } elseif ($despesa === 'rpci') {
            $leitura->texto('numero_pedido_rpci', true, 100);
            DocumentosDoAnexo::ler($leitura, 'rpci');
        }
    }
}
