<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Closure;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\DocumentosDoAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegraDosAnexos;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Os campos de um caminho do pedido administrativo (RN-107), com o nome jform[caminho][...], o valor que voltou e o
 * erro de cada um. Os ids levam o tipo, porque caminhos diferentes repetem campos (código do produto, de acordo).
 * Com o desenho, o campo segue a configuração do bloco do tipo (RN-114, RN-117): sem ajuste, o HTML é o de hoje.
 */
final class CamposDoCaminho
{
    private string $tipo = '';
    private string $bloco = '';

    private ?DesenhoDoFormulario $doBloco = null;

    /**
     * @param array<string, string> $valores
     * @param array<string, string> $erros com as chaves "caminho.<campo>" e "anexos.<campo>"
     * @param array<string, list<array{valor: string, texto: string, definicao?: ?string, atributos?: string}>> $listas
     *     as opções ativas por lista; os atributos já escapados vão na opção (os centros de custo levam as unidades,
     *     RN-137); a descrição aparece abaixo da seleção (RN-146)
     */
    public function __construct(
        private readonly array $valores,
        private readonly array $erros,
        private readonly array $listas,
        private readonly ?DesenhoDoFormulario $desenho = null,
    ) {
    }

    public function para(string $tipo): self
    {
        return $this->doBloco($tipo, $tipo);
    }

    /**
     * Os trechos dos campos do tipo na ordem da configuração; o campo que depende de outro vai dentro do trecho dele.
     *
     * @param array<string, Closure(): string> $trechos por chave do campo
     */
    public function ordem(array $trechos): string
    {
        return $this->doBloco === null
            ? implode('', array_map(static fn (Closure $trecho): string => $trecho(), $trechos))
            : (string) $this->desenho?->campos($this->tipo, $trechos);
    }

    public function texto(string $nome, string $rotulo, bool $obrigatorio = true, string $extra = ''): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $obrigatorio = $this->obrigatorio($nome, $obrigatorio);
        $entrada = '<input class="' . $this->classe($nome) . '" id="' . $this->id($nome) . '" name="'
            . $this->nome($nome) . '" value="' . $this->valor($nome) . '"'
            . $this->atributos($nome, ($obrigatorio ? 'required ' : '') . $extra) . '>';

        return $this->grupo($nome, $this->rotulo($nome, $rotulo, $obrigatorio), $entrada);
    }

    public function area(string $nome, string $rotulo, bool $obrigatorio = true, string $dica = ''): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $obrigatorio = $this->obrigatorio($nome, $obrigatorio);
        $entrada = '<textarea class="' . $this->classe($nome) . '" id="' . $this->id($nome) . '" name="'
            . $this->nome($nome) . '"' . $this->atributos($nome, 'rows="3"' . ($obrigatorio ? ' required' : ''))
            . '>' . $this->valor($nome) . '</textarea>';

        return $this->grupo($nome, $this->rotulo($nome, $rotulo, $obrigatorio), $entrada, $dica);
    }

    /** @param array<int|string, string> $opcoes chave de idioma por valor */
    public function escolha(string $nome, string $rotulo, array $opcoes, bool $obrigatorio = true): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        // RN-128 (achado 94): em cartões; dois lado a lado, como Sim e Não.
        $obrigatorio = $this->obrigatorio($nome, $obrigatorio);
        $html = '<fieldset class="escolha' . (count($opcoes) === 2 ? ' escolha--lado' : '') . '"><legend>'
            . $this->rotulo($nome, $rotulo, $obrigatorio) . '</legend>';
        foreach ($opcoes as $valor => $chave) {
            $marcado = ($this->valores[$nome] ?? '') === (string) $valor ? ' checked' : '';
            // PEN-009: o navegador cobra a escolha antes do resumo (RN-133); desligada no desvio fechado, não cobra.
            $html .= '<label class="escolha__item"><input type="radio" id="' . $this->id($nome) . '_' . $valor
                . '" name="' . $this->nome($nome) . '" value="' . $valor . '"' . ($obrigatorio ? ' required' : '')
                . $marcado . '><span'
                . ' class="escolha__texto">' . Text::_($chave) . '</span></label>';
        }

        // RN-146: a ajuda padrão do campo, como nos outros tipos.
        $ajuda = $this->ajuda($nome, '');

        return $html . ($ajuda === '' ? '' : '<div class="form-text">' . $ajuda . '</div>') . $this->erro($nome)
            . '</fieldset>';
    }

    public function simOuNao(string $nome, string $rotulo): string
    {
        return $this->escolha($nome, $rotulo, ['1' => 'COM_CENTRO_PEDIDO_SIM', '0' => 'COM_CENTRO_PEDIDO_NAO']);
    }

    /** Uma lista editável (RN-108); com "Outro", o texto aparece só quando ele é escolhido. */
    public function opcao(string $nome, string $rotulo, Lista $lista, bool $comOutro = false): string
    {
        if (!$this->aparece($nome)) {
            return '';
        }
        $obrigatorio = $this->obrigatorio($nome, true);
        $atual = $this->valores[$nome] ?? '';
        $html = '<select class="form-select' . (isset($this->erros['caminho.' . $nome]) ? ' is-invalid' : '')
            . '" id="' . $this->id($nome) . '" name="' . $this->nome($nome) . '"' . ($obrigatorio ? ' required' : '')
            . '><option value="">' . Text::_('COM_CENTRO_ESCOLHA') . '</option>';
        $opcoes = $this->listas[$lista->value] ?? [];
        if ($comOutro) {
            $opcoes[] = OpcaoOutro::linha();
        }
        foreach ($opcoes as $opcao) {
            $html .= Escolha::opcaoDaSelecao($opcao, $atual);
        }
        $html = Escolha::comBusca($html . '</select>') . Escolha::descricaoAbaixo($this->id($nome), $opcoes);
        $html = $this->grupo($nome, $this->rotulo($nome, $rotulo, $obrigatorio), $html);
        if (!$comOutro) {
            return $html;
        }

        return $html . $this->revela($nome, 'outro', $this->texto($nome . '_outro', 'COM_CENTRO_ADM_QUAL', true));
    }

    /**
     * RN-147: um campo de arquivo para cada documento do grupo, pela chave, para a ordem da configuração.
     *
     * @return array<string, Closure(): string>
     */
    public function documentos(string $grupo, int $maximo, bool $obrigatorio = true): array
    {
        $trechos = [];
        foreach (DocumentosDoAnexo::GRUPOS[$grupo] as $documento) {
            $trechos[$documento] = fn (): string => $this->anexo(
                new CampoDeAnexo($documento, $maximo, $obrigatorio),
                'COM_CENTRO_ADM_DOC_' . strtoupper($documento)
            );
        }

        return $trechos;
    }

    /** RN-147: os documentos do grupo um depois do outro, dentro de um trecho que se revela. */
    public function documentosJuntos(string $grupo, int $maximo, bool $obrigatorio = true): string
    {
        return implode('', array_map(
            static fn (Closure $trecho): string => $trecho(),
            $this->documentos($grupo, $maximo, $obrigatorio)
        ));
    }

    /** RN-147: "Outros anexos", opcional, no fim do caminho. */
    public function outros(): string
    {
        $outros = new CampoDeAnexo(DocumentosDoAnexo::OUTROS, CampoDeAnexo::MAXIMO_PADRAO, false);

        return $this->anexo($outros, 'COM_CENTRO_ADM_OUTROS_ANEXOS');
    }

    /** O anexo com o número de arquivos, o tamanho e o obrigatório da configuração (RN-118). */
    public function anexo(CampoDeAnexo $campo, string $rotulo, string $dica = ''): string
    {
        if (!$this->aparece($campo->nome)) {
            return '';
        }
        $erro = $this->erros['anexos.' . $campo->nome] ?? '';
        $id = $this->id('anexo_' . $campo->nome);
        $obrigatorio = $this->obrigatorio($campo->nome, $campo->obrigatorio);
        $ajuda = $this->ajuda($campo->nome, $dica);

        [$arquivos, $megabytes] = $this->limitesDoAnexo($campo);

        $conteudo = '<label for="' . $id . '">'
            . $this->rotulo($campo->nome, $rotulo, $obrigatorio) . '</label>'
            . ModeloDoCampo::faixa(PedidoAdministrativo::CHAVE, $this->bloco . '.' . $campo->nome)
            . '<input type="file" multiple'
            . ' class="form-control' . ($erro === '' ? '' : ' is-invalid') . '" id="' . $id . '" name="jform[anexos]['
            . $campo->nome . '][]" aria-describedby="' . $id . '-dica"' . ($obrigatorio ? ' required' : '')
            . '><div class="form-text" id="' . $id . '-dica">' . ($ajuda === '' ? '' : $ajuda . ' ')
            . $this->limiteDoAnexo($campo) . '</div>'
            . ($erro === '' ? '' : '<div class="invalid-feedback d-block">' . htmlspecialchars($erro) . '</div>');

        return CartaoDeArquivo::envolver($conteudo, $arquivos, $megabytes);
    }

    /** O dado que a conta já tem (RN-113): aparece mascarado e não se digita. */
    public function daConta(string $nome, string $rotulo, string $mascarado): string
    {
        return $this->aparece($nome) ? '<div class="control-group"><span class="form-label d-block">'
            . ($this->doBloco?->rotulo($nome, $rotulo) ?? Text::_($rotulo)) . '</span>'
            . DadoPessoal::marcar(htmlspecialchars($mascarado, ENT_COMPAT, 'UTF-8')) . '</div>' : '';
    }

    /**
     * RN-107: "Entrega e dados contábeis"; sem a entrega, o fecho do Forms que pagamentos, prestação de contas e
     * viagens usam (Forms 81eff). O bloco é configurado uma vez e vale em todos os tipos (RN-116).
     */
    public function contabil(bool $comEntrega): string
    {
        $campos = $this->doBloco(PedidoAdministrativo::ENTREGA, $this->tipo);
        $trechos = [
            'local_entrega' => fn (): string => $comEntrega
                ? $campos->opcao('local_entrega', 'COM_CENTRO_ADM_LOCAL_ENTREGA', Lista::LocaisEntrega, true) : '',
            'centro_custo' => fn (): string
                => $campos->contabilDaLista('centro_custo', 'COM_CENTRO_ADM_CENTRO_CUSTO', Lista::CentrosCusto),
            'item_contabil' => fn (): string
                => $campos->contabilDaLista('item_contabil', 'COM_CENTRO_ADM_ITEM_CONTABIL', Lista::ItensContabeis),
            'classe_valor' => fn (): string
                => $campos->contabilDaLista('classe_valor', 'COM_CENTRO_ADM_CLASSE_VALOR', Lista::ClassesValor),
            'observacoes' => fn (): string => $campos->area('observacoes', 'COM_CENTRO_ADM_OBSERVACOES', false),
        ];

        $titulo = Text::_($comEntrega ? 'COM_CENTRO_ADM_ENTREGA_E_CONTABIL' : 'COM_CENTRO_ADM_CONTABIL');

        return '<h3>' . ($this->desenho?->tituloDoBloco(PedidoAdministrativo::ENTREGA, $titulo) ?? $titulo) . '</h3>'
            . $this->desenho?->introducaoDoBloco(PedidoAdministrativo::ENTREGA)
            . ($this->desenho === null ? $campos->ordem($trechos)
                : $this->desenho->campos(PedidoAdministrativo::ENTREGA, $trechos));
    }

    /** RN-137, RN-148: a opção da lista, com "Outro"; com a lista vazia, o texto digitado. */
    private function contabilDaLista(string $nome, string $rotulo, Lista $lista): string
    {
        return ($this->listas[$lista->value] ?? []) === [] ? $this->texto($nome, $rotulo, true, 'maxlength="100"')
            : $this->opcao($nome, $rotulo, $lista, true);
    }

    /** O desvio interno do caminho: o bloco aparece só quando o campo tem um dos valores (separados por |). */
    public function revela(string $campo, string $valores, string $html): string
    {
        return '<div class="centro-pedido__revela" data-mostra-se="' . $campo . '=' . $valores . '">' . $html
            . '</div>';
    }

    /** Os campos de outro bloco da configuração, com os ids do tipo. */
    private function doBloco(string $bloco, string $tipo): self
    {
        $outro = clone $this;
        $outro->tipo = $tipo;
        $outro->bloco = $bloco;
        $outro->doBloco = $this->desenho?->bloco($bloco);

        return $outro;
    }

    /** @return array{int, int} o máximo de arquivos e de megabytes por arquivo, com os ajustes do painel */
    private function limitesDoAnexo(CampoDeAnexo $campo): array
    {
        $limites = $this->doBloco?->limitesAjustados($campo->nome);

        return [
            $limites->arquivos ?? $campo->maximo,
            $limites->megabytes ?? intdiv($campo->bytes, RegraDosAnexos::MEGABYTE),
        ];
    }

    private function limiteDoAnexo(CampoDeAnexo $campo): string
    {
        [$arquivos, $megabytes] = $this->limitesDoAnexo($campo);

        return $megabytes * RegraDosAnexos::MEGABYTE === RegraDosAnexos::MAXIMO_DE_BYTES
            ? Text::plural('COM_CENTRO_ADM_ANEXO_DICA', $arquivos)
            : Text::plural('COM_CENTRO_ADM_ANEXO_DICA_TAMANHO', $arquivos, $megabytes);
    }

    /** @param string $dica chave de idioma da linha de ajuda; vazia, sem ajuda */
    private function grupo(string $nome, string $rotulo, string $entrada, string $dica = ''): string
    {
        $ajuda = $this->ajuda($nome, $dica);
        $texto = $ajuda === '' ? '' : '<div class="form-text">' . $ajuda . '</div>';

        return '<div class="control-group"><label for="' . $this->id($nome) . '">' . $rotulo . '</label>' . $entrada
            . $texto . $this->erro($nome) . '</div>';
    }

    private function aparece(string $nome): bool
    {
        return $this->doBloco?->aparece($nome) ?? true;
    }

    private function obrigatorio(string $nome, bool $deHoje): bool
    {
        return $this->doBloco?->obrigatorio($nome, $deHoje) ?? $deHoje;
    }

    /** Os atributos de hoje, com os limites e o obrigatório ajustados; com espaço antes, se houver algum. */
    private function atributos(string $nome, string $deHoje): string
    {
        $atributos = trim($this->doBloco?->atributos($nome, trim($deHoje)) ?? trim($deHoje));
        // PEN-004: coberto na captura dos achados.
        $atributos .= in_array($nome, DadoPessoal::DO_ADMINISTRATIVO, true) ? ' ' . DadoPessoal::ATRIBUTO : '';

        return trim($atributos) === '' ? '' : ' ' . trim($atributos);
    }

    private function rotulo(string $nome, string $rotulo, bool $obrigatorio): string
    {
        return ($this->doBloco?->rotulo($nome, $rotulo) ?? Text::_($rotulo)) . ($obrigatorio ? ' *' : '');
    }

    private function ajuda(string $nome, string $dica): string
    {
        return $this->doBloco?->ajuda($nome, $dica) ?? Text::_($dica);
    }

    private function erro(string $nome): string
    {
        $erro = $this->erros['caminho.' . $nome] ?? '';

        return $erro === '' ? '' : '<div class="invalid-feedback d-block">' . htmlspecialchars($erro) . '</div>';
    }

    private function classe(string $nome): string
    {
        return 'form-control' . (isset($this->erros['caminho.' . $nome]) ? ' is-invalid' : '');
    }

    private function id(string $nome): string
    {
        return 'adm_' . $this->tipo . '_' . $nome;
    }

    private function nome(string $nome): string
    {
        return 'jform[caminho][' . $nome . ']';
    }

    private function valor(string $nome): string
    {
        return htmlspecialchars($this->valores[$nome] ?? '');
    }
}
