<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Administrativo;

/**
 * RN-147 (chamado 104): o anexo que pedia vários documentos num campo só vira um campo para cada documento, com o
 * obrigatório e o limite do campo de antes, e o caminho termina com "Outros anexos", opcional. Os pedidos antigos
 * guardam os arquivos na chave do grupo, que a ficha continua a mostrar.
 */
final class DocumentosDoAnexo
{
    public const OUTROS = 'outros_anexos';

    /** @var array<string, list<string>> os documentos de cada grupo, na ordem da tela */
    public const GRUPOS = [
        'obrigatorios' => [
            'sc_contrato', 'sc_ficha_produto', 'sc_tr', 'sc_justificativa_tecnica', 'sc_atesto_saldo',
            'sc_justificativa_preco',
        ],
        'anexos_notas_fiscais' => ['nf_atestada', 'nf_boleto'],
        'anexos_reembolsos' => ['reembolso_passagens', 'reembolso_transporte', 'reembolso_formulario'],
        'anexos_taxas' => ['taxa_justificativa', 'taxa_boleto_nf'],
        'nf_danfe' => ['danfe_nf', 'danfe_boleto', 'danfe_pedido'],
        'rpci' => ['rpci_formulario', 'rpci_pedido', 'rpci_fin042', 'rpci_inss'],
        'locacao_documentos' => ['locacao_cnh', 'locacao_direcao_defensiva', 'locacao_sl006'],
        'de_acordo' => ['de_acordo_lider', 'de_acordo_orcamento', 'de_acordo_justificativa'],
    ];

    /** Lê cada documento do grupo como um anexo próprio, com o limite e o obrigatório do grupo. */
    public static function ler(
        Leitura $leitura,
        string $grupo,
        int $maximo = CampoDeAnexo::MAXIMO_PADRAO,
        bool $obrigatorio = true,
    ): void {
        foreach (self::GRUPOS[$grupo] as $documento) {
            $leitura->anexo($documento, $maximo, $obrigatorio);
        }
    }

    public static function lerOutros(Leitura $leitura): void
    {
        $leitura->anexo(self::OUTROS, CampoDeAnexo::MAXIMO_PADRAO, false);
    }
}
