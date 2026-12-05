<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formatos;

/** Texto para comparar numa busca: sem acentos, sem maiúsculas e com os espaços juntados (RN-143, RN-04). */
final class TextoDeBusca
{
    private const ACENTOS = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'ñ' => 'n',
    ];

    public static function de(string $texto): string
    {
        $minusculas = strtr(mb_strtolower(trim($texto)), self::ACENTOS);

        return preg_replace('/\s+/u', ' ', $minusculas) ?? $minusculas;
    }

    /** Se o termo, já passado por de(), aparece em algum dos textos. Termo vazio aparece em todos. */
    public static function aparece(string $termo, string ...$textos): bool
    {
        foreach ($textos as $texto) {
            if (str_contains(self::de($texto), $termo)) {
                return true;
            }
        }

        return $termo === '';
    }
}
