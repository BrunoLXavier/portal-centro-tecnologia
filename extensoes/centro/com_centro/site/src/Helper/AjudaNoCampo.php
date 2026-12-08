<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

\defined('_JEXEC') or die;

/**
 * Onde a ajuda do campo entra no HTML (RN-185): dentro do invólucro do campo (`control-group` ou `fieldset.escolha`),
 * no mesmo pai do rótulo, para o CSS do tema a pôr logo abaixo dele. Um invólucro de fora (campo que se revela,
 * coluna da grade) é atravessado até o campo (chamado 116), e o cabeçalho do bloco antes dele fica de fora. Sem
 * invólucro conhecido, a ajuda vai depois, como antes.
 */
final class AjudaNoCampo
{
    private const ATRAVESSA = '/^<div class="(?:centro-pedido__revela|col-)[^"]*"[^>]*>/';
    private const CABECALHO = '#^<(h2|p)\b[^>]*>.*?</\1>#s';
    private const CAMPO = '/^<(div) class="control-group[^"]*"[^>]*>|^<(fieldset) class="escolha[^"]*"[^>]*>/';

    public static function por(string $html, string $ajuda): string
    {
        $limpo = trim($html);
        // O título e a introdução do bloco que o trecho traz antes do campo (Pedir acesso) ficam fora da conta.
        if (preg_match(self::CABECALHO, $limpo, $cabecalho) === 1) {
            return $cabecalho[0] . self::por(substr($limpo, strlen($cabecalho[0])), $ajuda);
        }
        if (preg_match(self::ATRAVESSA, $limpo, $abertura) === 1 && self::fechaNoFim($limpo, 'div')) {
            $dentro = substr($limpo, strlen($abertura[0]), -strlen('</div>'));
            $junto = self::noCampo($dentro, $ajuda) ?? $dentro . $ajuda;

            return $abertura[0] . $junto . '</div>';
        }

        return self::noCampo($limpo, $ajuda) ?? $html . $ajuda;
    }

    private static function noCampo(string $html, string $ajuda): ?string
    {
        $limpo = trim($html);
        if (preg_match(self::CAMPO, $limpo, $abertura, PREG_UNMATCHED_AS_NULL) !== 1) {
            return null;
        }
        $tag = $abertura[1] ?? $abertura[2] ?? 'div';
        if (!self::fechaNoFim($limpo, $tag)) {
            return null;
        }
        $fim = '</' . $tag . '>';

        return substr($limpo, 0, -strlen($fim)) . $ajuda . $fim;
    }

    /** O primeiro elemento fecha no fim do texto: o trecho é um elemento só, e a ajuda não cai num irmão. */
    private static function fechaNoFim(string $html, string $tag): bool
    {
        if (!str_ends_with($html, '</' . $tag . '>')) {
            return false;
        }
        preg_match_all('#<(/?)' . $tag . '\b[^>]*>#i', $html, $marcas, PREG_OFFSET_CAPTURE);
        $profundidade = 0;
        foreach ($marcas[1] as $i => [$barra]) {
            $profundidade += $barra === '/' ? -1 : 1;
            if ($profundidade === 0) {
                return $marcas[0][$i][1] + strlen($marcas[0][$i][0]) === strlen($html);
            }
        }

        return false;
    }
}
