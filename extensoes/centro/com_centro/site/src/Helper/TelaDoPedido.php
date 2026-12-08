<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\DetalhesDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Pedaços de HTML que "Pedir visita" e "Pedir evento" dividem: o erro abaixo do campo, o campo do Joomla com o
 * erro, Sim/Não em linhas (RN-26, RN-28) e caixas de várias escolhas (laboratórios, públicos, necessidades).
 */
final class TelaDoPedido
{
    /**
     * @param array<string, string> $erros mensagem por nome de campo
     * @param ?DesenhoDoFormulario $desenho nome, ajuda e obrigatório pela configuração (ADR 0008)
     */
    public function __construct(
        private readonly Form $form,
        private readonly array $erros,
        private readonly ?DesenhoDoFormulario $desenho = null,
    ) {
    }

    public function erro(string $nome): string
    {
        return isset($this->erros[$nome])
            ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">'
                . htmlspecialchars($this->erros[$nome]) . '</div>'
            : '';
    }

    public function campo(string $nome): string
    {
        return $this->form->renderField($nome) . $this->erro($nome);
    }

    public function valor(string $nome): string
    {
        $valor = $this->form->getValue($nome);

        return is_scalar($valor) ? (string) $valor : '';
    }

    /** Sim e Não em linhas; o bloco que se abre com Sim usa data-revela="<nome>" (script do leiaute). */
    public function simNao(string $nome, string $rotulo, bool $obrigatorio): string
    {
        $obrigatorio = $this->desenho?->obrigatorio($nome, $obrigatorio) ?? $obrigatorio;
        $html = '<fieldset class="escolha escolha--lado" id="jform_' . $nome . '"><legend>'
            . $this->rotulo($nome, $rotulo) . ($obrigatorio ? ' *' : '') . '</legend>';
        foreach (['1' => 'COM_CENTRO_PEDIDO_SIM', '0' => 'COM_CENTRO_PEDIDO_NAO'] as $chave => $texto) {
            $valor = (string) $chave;
            $html .= '<label class="escolha__item"><input type="radio" name="jform[' . $nome . ']" value="' . $valor
                . '"' . ($obrigatorio ? ' required' : '') . ($this->valor($nome) === $valor ? ' checked' : '')
                . '><span class="escolha__texto">' . Text::_($texto) . '</span></label>';
        }

        return $html . $this->erro($nome) . '</fieldset>';
    }

    /** RN-179: o texto do "Outro" do campo, com o valor e o erro da volta do envio. */
    public function outro(string $nome, Lista $lista): string
    {
        $valor = $this->form->getValue($nome);
        $escolhido = is_array($valor) ? in_array(RespostaOutro::VALOR, $valor, true) : $valor === RespostaOutro::VALOR;

        return OpcaoOutro::texto(
            'jform[' . $nome . ']',
            $lista,
            new TextoDoOutro($this->valor($nome . '_outro'), $this->erro($nome . '_outro'), $escolhido)
        );
    }

    private function rotulo(string $nome, string $chave): string
    {
        return $this->desenho?->rotulo($nome, $chave) ?? Text::_($chave);
    }

    private static function caixaDoOutro(string $nome, bool $marcada): string
    {
        $outro = OpcaoOutro::linha();

        return '<label class="escolha__item"><input type="checkbox" name="jform[' . $nome . '][]" value="'
            . $outro['valor'] . '"' . ($marcada ? ' checked' : '')
            . '><span class="escolha__texto">' . htmlspecialchars($outro['texto'])
            . '<small class="escolha__definicao">' . htmlspecialchars($outro['definicao'])
            . '</small></span></label>';
    }

    /**
     * Caixas de marcar para uma lista de várias escolhas.
     *
     * @param list<\Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao> $opcoes
     */
    public function varias(string $nome, string $rotulo, array $opcoes, string $dica = ''): string
    {
        $escolhidas = (array) $this->form->getValue($nome, null, []);
        $marcadas = array_map('intval', $escolhidas);
        $html = '<fieldset class="escolha" id="jform_' . $nome . '"><legend>'
            . $this->rotulo($nome, $rotulo) . '</legend>';
        foreach ($opcoes as $opcao) {
            $texto = $opcao->complemento === null ? $opcao->nome : "{$opcao->complemento}: {$opcao->nome}";
            $html .= '<label class="escolha__item"><input type="checkbox" name="jform[' . $nome . '][]" value="'
                . (int) $opcao->id . '"' . (in_array((int) $opcao->id, $marcadas, true) ? ' checked' : '')
                . '><span class="escolha__texto">' . htmlspecialchars($texto) . '</span></label>';
        }
        // RN-179: as listas de várias do pedido terminam com "Outro", que abre o texto de um item por linha.
        $lista = DetalhesDoPedido::LISTAS_MULTIPLAS[$nome] ?? null;
        $html .= $lista === null ? '' : self::caixaDoOutro($nome, in_array(RespostaOutro::VALOR, $escolhidas, true));
        $dica = $dica === '' ? '' : '<div class="form-text">'
            . ($this->desenho?->ajuda($nome, $dica) ?? Text::_($dica)) . '</div>';

        $texto = $lista === null ? '' : $this->outro($nome, $lista);

        return $html . $dica . $this->erro($nome) . $texto . '</fieldset>';
    }
}
