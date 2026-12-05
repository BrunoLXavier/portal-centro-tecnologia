<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Modelos;

use PhpOffice\PhpWord\TemplateProcessor;

/**
 * O TemplateProcessor com os marcadores {{chave}}. Os delimitadores são estáticos e o construtor já conserta os
 * marcadores quebrados pela formatação com eles: por isso são definidos antes de abrir, e não com setMacroChars.
 */
final class ModeloWord extends TemplateProcessor
{
    public static function abrir(string $caminhoDocx): self
    {
        self::$macroOpeningChars = '{{';
        self::$macroClosingChars = '}}';

        return new self($caminhoDocx);
    }
}
