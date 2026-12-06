<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\Caminhos\EntregaEContabil;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegraDosAnexos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\BlocoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\CampoDoCatalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Catalogo;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\Limites;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoDoCatalogo;

/**
 * Pedido administrativo (RN-105 a RN-113): um bloco por tipo, com os campos que o Caminho dele lê, e o bloco "Entrega e
 * dados contábeis", configurado uma vez e lido por todos os tipos que o usam (RN-116). As chaves de campo se repetem
 * entre tipos (observações, código do produto): cada bloco tem as suas.
 */
final class PedidoAdministrativo
{
    public const CHAVE = 'administrativo';
    public const ENTREGA = EntregaEContabil::BLOCO;
    public const TRAVA = 'COM_CENTRO_FORMULARIOS_TRAVA_ADMINISTRATIVO';

    /**
     * RN-147: os nomes dos anexos que os pedidos de antes de um campo por documento guardaram, para a ficha.
     *
     * @var array<string, string>
     */
    public const ANEXOS_ANTIGOS = [
        'obrigatorios' => 'COM_CENTRO_ADM_ANEXOS_SC',
        'anexos_notas_fiscais' => 'COM_CENTRO_ADM_ANEXOS_NF',
        'anexos_reembolsos' => 'COM_CENTRO_ADM_ANEXOS_REEMBOLSOS',
        'anexos_taxas' => 'COM_CENTRO_ADM_ANEXOS_TAXAS',
        'nf_danfe' => 'COM_CENTRO_ADM_ANEXOS_NF_DANFE',
        'rpci' => 'COM_CENTRO_ADM_ANEXOS_RPCI',
        'locacao_documentos' => 'COM_CENTRO_ADM_ANEXOS_LOCACAO',
        'de_acordo' => 'COM_CENTRO_ADM_DE_ACORDO',
    ];

    public static function catalogo(): Catalogo
    {
        return new Catalogo(self::CHAVE, 'COM_CENTRO_SITE_ADM_TITULO', [
            BlocosDoPedido::solicitante(),
            new BlocoDoCatalogo('o_pedido', 'COM_CENTRO_SITE_ADM_O_PEDIDO', [
                Campos::escolha('coordenacao', 'COM_CENTRO_SITE_ADM_COORDENACAO', true)->comTrava(self::TRAVA),
                Campos::escolha('tipo', 'COM_CENTRO_SITE_ADM_TIPO', true)->comTrava(self::TRAVA),
            ]),
            self::aberturaDeSc(),
            self::tipo(TipoAdministrativo::CadastroProduto, [
                self::desvio(Campos::escolha('tipo_cadastro', self::rotulo('tipo_cadastro'), true)),
                Campos::area('unidade_medida', self::rotulo('unidade_medida'), 500)
                    ->dependenteDe('tipo_cadastro', ['consumo']),
                Campos::area('link_comercializacao', self::rotulo('link_comercializacao'), 2000)
                    ->dependenteDe('tipo_cadastro', ['consumo']),
                Campos::area('descricao', 'COM_CENTRO_ADM_DESCRICAO_PRODUTO', 250)
                    ->comAjuda('COM_CENTRO_ADM_DESCRICAO_PRODUTO_DICA'),
                self::anexo('mat15_orcamento', 'MAT15', 10, false),
                Campos::area('observacoes', self::rotulo('observacoes'), 2000, false),
            ]),
            CaminhosDoAdministrativo::viagens(),
            CaminhosDoAdministrativo::pagamentos(),
            self::tipo(TipoAdministrativo::PrestacaoContas, [
                Campos::simNao('houve_adiantamento', self::rotulo('houve_adiantamento')),
                self::anexo('fin007', 'ANEXOS_FIN007', 10, false),
                self::anexo('comprovantes', 'ANEXOS_COMPROVANTES', 10, true),
                self::anexo('autenticacao', 'ANEXOS_AUTENTICACAO', 10, false),
            ]),
            self::tipo(TipoAdministrativo::Armazem, self::item()),
            self::tipo(TipoAdministrativo::CompraDireta, [
                Campos::area('link_referencia', self::rotulo('link_referencia'), 2000),
                ...self::item(),
            ]),
            CaminhosDoAdministrativo::correios(),
            self::tipo(TipoAdministrativo::Malote, CaminhosDoAdministrativo::envio()),
            self::entrega(),
        ], 'index.php?option=com_centro&view=administrativo', self::textos());
    }

    /**
     * Os textos da página e os dois e-mails do pedido (PEN-008).
     *
     * @return list<TextoDoCatalogo>
     */
    private static function textos(): array
    {
        return [
            ...Textos::daPagina(
                ['COM_CENTRO_SITE_ADM_TITULO', 'COM_CENTRO_SITE_ADM_PARA_QUE', 'COM_CENTRO_CARTAO_ADMINISTRATIVO'],
                ['COM_CENTRO_SITE_MANUTENCAO_ENVIADO_TITULO', 'COM_CENTRO_SITE_ADM_AVISADO']
            ),
            ...Textos::doEmail(
                'pedido_novo',
                ['COM_CENTRO_SITE_AVISO_ADM_NOVO_ASSUNTO', ['numero', 'tipo']],
                ['COM_CENTRO_SITE_AVISO_ADM_NOVO_TEXTO', ['numero', 'tipo', 'link', 'coordenacao']]
            ),
            ...Textos::doEmail(
                'o_que_falta',
                ['COM_CENTRO_SITE_AVISO_ADM_CORRIGIDO_ASSUNTO', ['numero', 'tipo']],
                ['COM_CENTRO_SITE_AVISO_ADM_CORRIGIDO_TEXTO', ['numero', 'tipo', 'link', 'coordenacao']]
            ),
            ...Textos::doEmail(
                'documento_corrigido',
                ['COM_CENTRO_SITE_AVISO_ADM_CORRIGIDO_DOC_ASSUNTO', ['numero']],
                ['COM_CENTRO_SITE_AVISO_ADM_CORRIGIDO_DOC_TEXTO', ['numero', 'link']]
            ),
        ];
    }

    /** @param list<CampoDoCatalogo> $campos */
    public static function tipo(TipoAdministrativo $tipo, array $campos): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo($tipo->value, 'COM_CENTRO_ADM_TIPO_' . strtoupper($tipo->value), $campos);
    }

    /** O rótulo de cada campo do caminho é a chave COM_CENTRO_ADM_<CAMPO>, a mesma da ficha do painel. */
    public static function rotulo(string $campo): string
    {
        return 'COM_CENTRO_ADM_' . strtoupper($campo);
    }

    /** Pergunta que escolhe o desvio do caminho: travada (RN-115). */
    public static function desvio(CampoDoCatalogo $campo): CampoDoCatalogo
    {
        return $campo->comTrava(self::TRAVA);
    }

    /** Anexo do caminho (RN-109): até $arquivos arquivos de até 10 MB. */
    public static function anexo(string $chave, string $rotulo, int $arquivos, bool $obrigatorio): CampoDoCatalogo
    {
        $padrao = new Limites(arquivos: $arquivos, megabytes: intdiv(RegraDosAnexos::MAXIMO_DE_BYTES, 1024 * 1024));

        return Campos::anexo($chave, 'COM_CENTRO_ADM_' . $rotulo, $padrao, $obrigatorio);
    }

    /**
     * RN-147: um campo para cada documento do grupo, com o rótulo COM_CENTRO_ADM_DOC_<DOCUMENTO>.
     *
     * @param ?array{string, list<string>} $abreCom o campo de cima e os valores que abrem os documentos
     * @return list<CampoDoCatalogo>
     */
    public static function documentos(string $grupo, int $arquivos, bool $obrigatorio, ?array $abreCom = null): array
    {
        return array_map(static function (string $documento) use ($arquivos, $obrigatorio, $abreCom): CampoDoCatalogo {
            $campo = self::anexo($documento, 'DOC_' . strtoupper($documento), $arquivos, $obrigatorio);

            return $abreCom === null ? $campo : $campo->dependenteDe(...$abreCom);
        }, DocumentosDoAnexo::GRUPOS[$grupo]);
    }

    /** RN-147: "Outros anexos", opcional, no fim do caminho. */
    public static function outros(): CampoDoCatalogo
    {
        return self::anexo(DocumentosDoAnexo::OUTROS, 'OUTROS_ANEXOS', CampoDeAnexo::MAXIMO_PADRAO, false);
    }

    private static function aberturaDeSc(): BlocoDoCatalogo
    {
        return self::tipo(TipoAdministrativo::AberturaSc, [
            Campos::area('codigo_produto', self::rotulo('codigo_produto'), 2000)
                ->comAjuda('COM_CENTRO_ADM_CODIGO_PRODUTO_DICA'),
            Campos::escolha('rubrica', self::rotulo('rubrica'), true),
            ...self::documentos('obrigatorios', 10, true),
            self::outros(),
        ]);
    }

    /** @return list<CampoDoCatalogo> o trecho que armazém e compra direta dividem */
    private static function item(): array
    {
        return [
            Campos::area('codigo_produto', self::rotulo('codigo_produto'), 2000)
                ->comAjuda('COM_CENTRO_ADM_CODIGO_PRODUTO_DICA'),
            ...self::documentos('de_acordo', 4, true),
            self::outros(),
        ];
    }

    private static function entrega(): BlocoDoCatalogo
    {
        return new BlocoDoCatalogo(self::ENTREGA, 'COM_CENTRO_ADM_ENTREGA_E_CONTABIL', [
            Campos::escolha('local_entrega', self::rotulo('local_entrega'), true),
            Campos::escolha('centro_custo', self::rotulo('centro_custo'), true),
            Campos::escolha('item_contabil', self::rotulo('item_contabil'), true),
            Campos::escolha('classe_valor', self::rotulo('classe_valor'), true),
            Campos::area('observacoes', self::rotulo('observacoes'), 2000, false),
        ]);
    }
}
