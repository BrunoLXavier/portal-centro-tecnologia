<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Factory;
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
     * RN-148: sempre em seleção, obrigatória, qualquer que seja o número de opções: os dados contábeis, com busca.
     *
     * @param list<array{valor: string, texto: string, definicao?: ?string, atributos?: string}> $opcoes
     */
    public static function emSelecao(
        string $nome,
        string $rotulo,
        array $opcoes,
        string $selecionado,
        string $erro = '',
    ): string {
        $legenda = htmlspecialchars($rotulo) . ' *';

        return self::selecao($nome, 'jform_' . $nome, $legenda, $opcoes, $selecionado, '', $erro);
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

    /**
     * RN-146 (chamado 103): a seleção mostra a descrição da opção na lista da busca (Choices.js, com
     * data-label-description) e, depois de escolher, abaixo do campo (descricaoAbaixo).
     *
     * @param list<array{valor: string, texto: string, definicao?: ?string, atributos?: string}> $opcoes
     */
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
        $html = '<select class="form-select' . ($erro === '' ? '' : ' is-invalid') . '" id="' . $id
            . '" name="jform[' . $nome . ']"' . ($vazio === '' ? ' required' : '')
            . '><option value="">' . htmlspecialchars($primeira) . '</option>';
        foreach ($opcoes as $opcao) {
            $html .= self::opcaoDaSelecao($opcao, $selecionado);
        }
        $html = self::comBusca($html . '</select>', $opcoes);

        return '<div class="control-group"><label for="' . $id . '">' . $legenda . '</label>' . $html
            . self::descricaoAbaixo($id, $opcoes) . $erro . '</div>';
    }

    /**
     * RN-146: a linha que o formulario-site.js preenche com a descrição da opção escolhida. As descrições vão num
     * JSON à parte, porque o Choices.js refaz as opções da seleção. Sem nenhuma descrição, nada.
     *
     * @param list<array{valor: string, texto: string, definicao?: ?string}> $opcoes
     */
    public static function descricaoAbaixo(string $id, array $opcoes): string
    {
        $descricoes = [];
        foreach ($opcoes as $opcao) {
            $descricao = trim((string) ($opcao['definicao'] ?? ''));
            if ($descricao !== '') {
                $descricoes[$opcao['valor']] = $descricao;
            }
        }

        return $descricoes === [] ? '' : '<div class="escolha__descricao form-text" data-descricao-de="' . $id
            . '" data-descricoes="' . htmlspecialchars((string) json_encode($descricoes, JSON_UNESCAPED_UNICODE))
            . '" hidden></div>';
    }

    /**
     * RN-146: a opção da seleção, com a descrição que a busca mostra.
     *
     * @param array{valor: string, texto: string, definicao?: ?string, atributos?: string} $opcao
     */
    public static function opcaoDaSelecao(array $opcao, string $selecionado): string
    {
        $descricao = trim((string) ($opcao['definicao'] ?? ''));

        return '<option value="' . htmlspecialchars($opcao['valor']) . '"' . self::atributos($opcao)
            . ($descricao === '' ? '' : ' data-label-description="' . htmlspecialchars($descricao) . '"')
            . ($opcao['valor'] === $selecionado ? ' selected' : '') . '>' . htmlspecialchars($opcao['texto'])
            . '</option>';
    }

    /**
     * RN-146, RN-148: a seleção com a busca por digitação (Choices.js), que mostra a descrição de cada opção. A lista
     * que o script da página filtra (opções com atributos, como os centros de custo por unidade, RN-134) fica comum.
     *
     * @param list<array{valor: string, texto: string, definicao?: ?string, atributos?: string}> $opcoes
     */
    public static function comBusca(string $selecao, array $opcoes): string
    {
        if (array_filter($opcoes, static fn (array $opcao): bool => ($opcao['atributos'] ?? '') !== '') !== []) {
            return $selecao;
        }
        self::usarBusca();

        return '<joomla-field-fancy-select search-placeholder="'
            . htmlspecialchars(Text::_('COM_CENTRO_ESCOLHA_BUSCA')) . '">' . $selecao . '</joomla-field-fancy-select>';
    }

    private static function usarBusca(): void
    {
        $aplicacao = Factory::getApplication();
        $documento = $aplicacao instanceof CMSWebApplicationInterface ? $aplicacao->getDocument() : null;
        if (!$documento instanceof HtmlDocument) {
            return;
        }
        Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
        Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');
        $documento->getWebAssetManager()->usePreset('choicesjs')->useScript('webcomponent.field-fancy-select');
    }

    /** @param array{atributos?: string} $opcao */
    private static function atributos(array $opcao): string
    {
        return ($opcao['atributos'] ?? '') === '' ? '' : ' ' . $opcao['atributos'];
    }
}
