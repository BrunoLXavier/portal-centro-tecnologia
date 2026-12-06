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

    /**
     * Junta só o marcador que a formatação quebrou: entre as chaves, apenas etiquetas do XML. O conserto do PHPWord
     * também juntava a chave de um identificador do Word (imagem, linha de assinatura: "{28A0...}") com o próximo
     * marcador, apagava as etiquetas entre os dois e deixava o XML inválido, que o conversor recusava.
     *
     * @param string|false $documentPart
     * @return string|false
     */
    protected function fixBrokenMacros($documentPart)
    {
        // Word sem settings.xml: o PHPWord passa false, e o conserto original devolvia como veio.
        if (!is_string($documentPart)) {
            return $documentPart;
        }
        $etiquetas = '(?:<[^<>]*>)*';

        return (string) preg_replace_callback(
            '/\{' . $etiquetas . '\{[^{}<>]*(?:<[^<>]*>[^{}<>]*)*\}' . $etiquetas . '\}/',
            static fn (array $quebrado): string => strip_tags($quebrado[0]),
            $documentPart
        );
    }
}
