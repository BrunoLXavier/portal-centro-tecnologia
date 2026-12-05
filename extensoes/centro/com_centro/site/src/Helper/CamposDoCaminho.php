<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Os campos de um caminho do pedido administrativo (RN-107), com o nome jform[caminho][...], o valor que voltou e o
 * erro de cada um. Os ids levam o tipo, porque caminhos diferentes repetem campos (código do produto, de acordo).
 */
final class CamposDoCaminho
{
    /**
     * @param array<string, string> $valores
     * @param array<string, string> $erros com as chaves "caminho.<campo>" e "anexos.<campo>"
     * @param array<string, list<array{valor: string, texto: string}>> $listas as opções ativas por lista
     */
    public function __construct(
        private readonly array $valores,
        private readonly array $erros,
        private readonly array $listas,
        private readonly string $tipo = '',
    ) {
    }

    public function para(string $tipo): self
    {
        return new self($this->valores, $this->erros, $this->listas, $tipo);
    }

    public function texto(string $nome, string $rotulo, bool $obrigatorio = true, string $extra = ''): string
    {
        $entrada = '<input class="' . $this->classe($nome) . '" id="' . $this->id($nome) . '" name="'
            . $this->nome($nome) . '" value="' . $this->valor($nome) . '"' . ($obrigatorio ? ' required' : '')
            . ($extra === '' ? '' : ' ' . $extra) . '>';

        return $this->grupo($nome, $this->rotulo($rotulo, $obrigatorio), $entrada);
    }

    public function area(string $nome, string $rotulo, bool $obrigatorio = true, string $dica = ''): string
    {
        $entrada = '<textarea class="' . $this->classe($nome) . '" id="' . $this->id($nome) . '" name="'
            . $this->nome($nome) . '" rows="3"' . ($obrigatorio ? ' required' : '') . '>'
            . $this->valor($nome) . '</textarea>';

        return $this->grupo($nome, $this->rotulo($rotulo, $obrigatorio), $entrada, $dica);
    }

    /** @param array<int|string, string> $opcoes chave de idioma por valor */
    public function escolha(string $nome, string $rotulo, array $opcoes, bool $obrigatorio = true): string
    {
        $html = '<fieldset class="control-group"><legend class="fs-6">' . Text::_($rotulo)
            . ($obrigatorio ? ' *' : '') . '</legend>';
        foreach ($opcoes as $valor => $chave) {
            $id = $this->id($nome) . '_' . $valor;
            $marcado = ($this->valores[$nome] ?? '') === (string) $valor ? ' checked' : '';
            $html .= '<div class="form-check form-check-inline"><input class="form-check-input" type="radio" id="'
                . $id . '" name="' . $this->nome($nome) . '" value="' . $valor . '"' . $marcado . '><label'
                . ' class="form-check-label" for="' . $id . '">' . Text::_($chave) . '</label></div>';
        }

        return $html . $this->erro($nome) . '</fieldset>';
    }

    public function simOuNao(string $nome, string $rotulo): string
    {
        return $this->escolha($nome, $rotulo, ['1' => 'COM_CENTRO_PEDIDO_SIM', '0' => 'COM_CENTRO_PEDIDO_NAO']);
    }

    /** Uma lista editável (RN-108); com "Outro", o texto aparece só quando ele é escolhido. */
    public function opcao(string $nome, string $rotulo, Lista $lista, bool $comOutro = false): string
    {
        $atual = $this->valores[$nome] ?? '';
        $html = '<select class="form-select' . (isset($this->erros['caminho.' . $nome]) ? ' is-invalid' : '')
            . '" id="' . $this->id($nome) . '" name="' . $this->nome($nome) . '" required><option value="">'
            . Text::_('COM_CENTRO_ESCOLHA') . '</option>';
        $opcoes = $this->listas[$lista->value] ?? [];
        if ($comOutro) {
            $opcoes[] = ['valor' => 'outro', 'texto' => Text::_('COM_CENTRO_ADM_OUTRO')];
        }
        foreach ($opcoes as $opcao) {
            $html .= '<option value="' . htmlspecialchars($opcao['valor']) . '"'
                . ($opcao['valor'] === $atual ? ' selected' : '') . '>' . htmlspecialchars($opcao['texto'])
                . '</option>';
        }
        $html = $this->grupo($nome, $this->rotulo($rotulo, true), $html . '</select>');
        if (!$comOutro) {
            return $html;
        }

        return $html . $this->revela($nome, 'outro', $this->texto($nome . '_outro', 'COM_CENTRO_ADM_QUAL', true));
    }

    public function anexo(CampoDeAnexo $campo, string $rotulo, string $dica = ''): string
    {
        $erro = $this->erros['anexos.' . $campo->nome] ?? '';
        $id = $this->id('anexo_' . $campo->nome);
        $limite = Text::sprintf('COM_CENTRO_ADM_ANEXO_DICA', $campo->maximo);
        $texto = ($dica === '' ? '' : Text::_($dica) . ' ') . $limite;

        return '<div class="control-group"><label for="' . $id . '">' . Text::_($rotulo)
            . ($campo->obrigatorio ? ' *' : '') . '</label><input type="file" multiple class="form-control'
            . ($erro === '' ? '' : ' is-invalid') . '" id="' . $id . '" name="jform[anexos][' . $campo->nome
            . '][]" aria-describedby="' . $id . '-dica"' . ($campo->obrigatorio ? ' required' : '')
            . '><div class="form-text" id="' . $id . '-dica">' . $texto . '</div>'
            . ($erro === '' ? '' : '<div class="invalid-feedback d-block">' . htmlspecialchars($erro) . '</div>')
            . '</div>';
    }


    /**
     * RN-107: "Entrega e dados contábeis"; sem a entrega, o fecho do Forms que pagamentos, prestação de contas e
     * viagens usam (Forms 81eff).
     */
    public function contabil(bool $comEntrega): string
    {
        $entrega = $comEntrega
            ? $this->opcao('local_entrega', 'COM_CENTRO_ADM_LOCAL_ENTREGA', Lista::LocaisEntrega, true) : '';

        return '<h3>' . Text::_($comEntrega ? 'COM_CENTRO_ADM_ENTREGA_E_CONTABIL' : 'COM_CENTRO_ADM_CONTABIL') . '</h3>'
            . $entrega
            . $this->opcao('centro_custo', 'COM_CENTRO_ADM_CENTRO_CUSTO', Lista::CentrosCusto)
            . $this->texto('item_contabil', 'COM_CENTRO_ADM_ITEM_CONTABIL', true, 'maxlength="100"')
            . $this->texto('classe_valor', 'COM_CENTRO_ADM_CLASSE_VALOR', true, 'maxlength="100"')
            . $this->area('observacoes', 'COM_CENTRO_ADM_OBSERVACOES', false);
    }

    /** O desvio interno do caminho: o bloco aparece só quando o campo tem um dos valores (separados por |). */
    public function revela(string $campo, string $valores, string $html): string
    {
        return '<div class="centro-pedido__revela" data-mostra-se="' . $campo . '=' . $valores . '">' . $html
            . '</div>';
    }

    /** @param string $dica chave de idioma da linha de ajuda; vazia, sem ajuda */
    private function grupo(string $nome, string $rotulo, string $entrada, string $dica = ''): string
    {
        $texto = $dica === '' ? '' : '<div class="form-text">' . Text::_($dica) . '</div>';

        return '<div class="control-group"><label for="' . $this->id($nome) . '">' . $rotulo . '</label>' . $entrada
            . $texto . $this->erro($nome) . '</div>';
    }

    private function rotulo(string $rotulo, bool $obrigatorio): string
    {
        return Text::_($rotulo) . ($obrigatorio ? ' *' : '');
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
