<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * RN-06 (chamado 60): lista com até 8 opções aparece como escolha única em linhas, com a explicação de cada opção
 * quando houver; com mais, como seleção. A forma acompanha a lista sozinha, conforme a administração a mantém.
 */
final class Escolha
{
    public const LIMITE_EM_LINHAS = 8;

    /**
     * @param list<array{valor: string, texto: string, definicao?: ?string, atributos?: string}> $opcoes texto e
     *     definição sem escapar; atributos já escapados, no cartão ou na opção (como data-unidades, RN-134)
     * @param string $vazio rótulo da opção vazia; '' quando o campo é obrigatório
     */
    public static function campo(
        string $nome,
        string $rotulo,
        array $opcoes,
        string $selecionado,
        string $vazio = '',
        string $erro = '',
    ): string {
        if (count($opcoes) > self::LIMITE_EM_LINHAS) {
            $legenda = htmlspecialchars($rotulo) . ($vazio === '' ? ' *' : '');

            return self::selecao($nome, 'jform_' . $nome, $legenda, $opcoes, $selecionado, $vazio, $erro);
        }

        return self::emCartoes($nome, $rotulo, $opcoes, $selecionado, $vazio, $erro);
    }

    /**
     * Sempre em cartões, qualquer que seja o número de opções: o Tipo de solicitação, que traz a descrição de cada
     * tipo dentro do cartão (RN-128, tela 6 do mockup da melhoria dos formulários).
     *
     * @param list<array{valor: string, texto: string, definicao?: ?string, atributos?: string}> $opcoes
     */
    public static function emCartoes(
        string $nome,
        string $rotulo,
        array $opcoes,
        string $selecionado,
        string $vazio = '',
        string $erro = '',
    ): string {
        $obrigatorio = $vazio === '';
        $legenda = htmlspecialchars($rotulo) . ($obrigatorio ? ' *' : '');
        $id = 'jform_' . $nome;
        if (!$obrigatorio) {
            array_unshift($opcoes, ['valor' => '', 'texto' => $vazio]);
        }
        $html = '<fieldset class="escolha" id="' . $id . '"><legend>' . $legenda . '</legend>';
        foreach ($opcoes as $opcao) {
            $valor = htmlspecialchars($opcao['valor']);
            $definicao = ($opcao['definicao'] ?? null) === null || $opcao['definicao'] === '' ? ''
                : '<small class="escolha__definicao">' . htmlspecialchars((string) $opcao['definicao']) . '</small>';
            $html .= '<label class="escolha__item"' . self::atributos($opcao) . '><input type="radio" name="jform['
                . $nome . ']" value="' . $valor
                . '"' . ($obrigatorio ? ' required' : '') . ($opcao['valor'] === $selecionado ? ' checked' : '')
                . '><span class="escolha__texto">' . htmlspecialchars($opcao['texto']) . $definicao . '</span></label>';
        }

        return $html . $erro . '</fieldset>';
    }

    /** @param list<array{valor: string, texto: string, definicao?: ?string, atributos?: string}> $opcoes */
    private static function selecao(
        string $nome,
        string $id,
        string $legenda,
        array $opcoes,
        string $selecionado,
        string $vazio,
        string $erro,
    ): string {
        $primeira = $vazio === '' ? Text::_('COM_CENTRO_SELECIONE') : $vazio;
        $html = '<div class="control-group"><label for="' . $id . '">' . $legenda . '</label><select class="form-select'
            . ($erro === '' ? '' : ' is-invalid') . '" id="' . $id . '" name="jform[' . $nome . ']"'
            . ($vazio === '' ? ' required' : '') . '><option value="">' . htmlspecialchars($primeira) . '</option>';
        foreach ($opcoes as $opcao) {
            $html .= '<option value="' . htmlspecialchars($opcao['valor']) . '"' . self::atributos($opcao)
                . ($opcao['valor'] === $selecionado ? ' selected' : '') . '>' . htmlspecialchars($opcao['texto'])
                . '</option>';
        }

        return $html . '</select>' . $erro . '</div>';
    }

    /** @param array{atributos?: string} $opcao */
    private static function atributos(array $opcao): string
    {
        return ($opcao['atributos'] ?? '') === '' ? '' : ' ' . $opcao['atributos'];
    }
}
