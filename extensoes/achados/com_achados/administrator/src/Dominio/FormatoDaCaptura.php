<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

/** RN-ACH-12: a captura é PNG ou JPEG, conferida pelo conteúdo (não pelo nome), e até o tamanho máximo. */
final class FormatoDaCaptura
{
    private const ASSINATURAS = ['png' => "\x89PNG\r\n\x1a\n", 'jpg' => "\xFF\xD8\xFF"];

    /** @return string a extensão do arquivo ("png" ou "jpg") */
    public static function conferir(string $conteudo, int $tamanhoMaximo): string
    {
        if (strlen($conteudo) > $tamanhoMaximo) {
            throw new RegistroInvalido('captura_grande');
        }
        foreach (self::ASSINATURAS as $extensao => $assinatura) {
            if (str_starts_with($conteudo, $assinatura)) {
                return $extensao;
            }
        }

        throw new RegistroInvalido('captura_formato');
    }
}
