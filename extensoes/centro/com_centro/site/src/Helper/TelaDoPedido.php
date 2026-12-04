<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Pedaços de HTML que "Pedir visita" e "Pedir evento" dividem: o erro abaixo do campo, o campo do Joomla com o
 * erro, Sim/Não em linhas (RN-26, RN-28) e caixas de várias escolhas (laboratórios, públicos, necessidades).
 */
final class TelaDoPedido
{
    /** @param array<string, string> $erros mensagem por nome de campo */
    public function __construct(private readonly Form $form, private readonly array $erros)
    {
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
        $html = '<fieldset class="escolha escolha--lado" id="jform_' . $nome . '"><legend>' . Text::_($rotulo)
            . ($obrigatorio ? ' *' : '') . '</legend>';
        foreach (['1' => 'COM_CENTRO_PEDIDO_SIM', '0' => 'COM_CENTRO_PEDIDO_NAO'] as $chave => $texto) {
            $valor = (string) $chave;
            $html .= '<label class="escolha__item"><input type="radio" name="jform[' . $nome . ']" value="' . $valor
                . '"' . ($obrigatorio ? ' required' : '') . ($this->valor($nome) === $valor ? ' checked' : '')
                . '><span class="escolha__texto">' . Text::_($texto) . '</span></label>';
        }

        return $html . $this->erro($nome) . '</fieldset>';
    }

    /**
     * Caixas de marcar para uma lista de várias escolhas.
     *
     * @param list<\Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao> $opcoes
     */
    public function varias(string $nome, string $rotulo, array $opcoes, string $dica = ''): string
    {
        $marcadas = array_map('intval', (array) $this->form->getValue($nome, null, []));
        $html = '<fieldset class="escolha" id="jform_' . $nome . '"><legend>' . Text::_($rotulo) . '</legend>';
        foreach ($opcoes as $opcao) {
            $texto = $opcao->complemento === null ? $opcao->nome : "{$opcao->complemento}: {$opcao->nome}";
            $html .= '<label class="escolha__item"><input type="checkbox" name="jform[' . $nome . '][]" value="'
                . (int) $opcao->id . '"' . (in_array((int) $opcao->id, $marcadas, true) ? ' checked' : '')
                . '><span class="escolha__texto">' . htmlspecialchars($texto) . '</span></label>';
        }
        $dica = $dica === '' ? '' : '<div class="form-text">' . Text::_($dica) . '</div>';

        return $html . $dica . $this->erro($nome) . '</fieldset>';
    }
}
