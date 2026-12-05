<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formatos;

/**
 * Placas de carro, uma por linha, seguidas do modelo (RN-136): a antiga, "ABC-1234" ou "ABC1234", ou a do Mercosul,
 * "ABC1D23", sem diferença de maiúscula. Guardadas em maiúsculas, a antiga com o traço.
 */
final class Placa
{
    public const MENSAGEM = 'Comece cada linha pela placa, como ABC-1234 ou ABC1D23.';

    private const PADRAO = '/^([A-Z]{3})-?(\d)([A-Z\d])(\d{2})(?![A-Z\d])/';

    /**
     * Cada linha preenchida começa por uma placa, que passa ao formato guardado; o resto da linha fica como veio.
     * Null quando alguma linha não começa por placa ou não há nenhuma linha.
     */
    public static function linhas(string $texto): ?string
    {
        $saida = [];
        foreach (preg_split('/\R/', $texto) ?: [] as $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }
            if (preg_match(self::PADRAO, strtoupper($linha), $partes) !== 1) {
                return null;
            }
            $antiga = ctype_digit($partes[3]);
            $saida[] = $partes[1] . ($antiga ? '-' : '') . $partes[2] . $partes[3] . $partes[4]
                . substr($linha, strlen($partes[0]));
        }

        return $saida === [] ? null : implode("\n", $saida);
    }
}
