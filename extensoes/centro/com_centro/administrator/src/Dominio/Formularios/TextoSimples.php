<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/**
 * O texto que a administração escreve vira HTML (RN-123): sai escapado, linha em branco separa parágrafos, quebra
 * simples vira <br> e endereço começado por http://, https:// ou www. vira link. Os marcadores viram os valores,
 * também escapados (RN-122). Nenhum HTML digitado passa.
 */
final class TextoSimples
{
    /**
     * Uma linha só, para títulos e assuntos: as quebras viram espaço.
     *
     * @param array<string, string> $valores por marcador, sem as chaves
     */
    public static function linha(string $texto, array $valores): string
    {
        return self::comValores((string) preg_replace('/\s*\n\s*/', ' ', trim($texto)), $valores);
    }

    /**
     * Os parágrafos separados por "</p><p class=...>", para ir dentro de um <p> de quem chama.
     *
     * @param array<string, string> $valores por marcador, sem as chaves
     */
    public static function paragrafos(string $texto, array $valores, string $classe = ''): string
    {
        $partes = preg_split('/\n\s*\n/', trim(str_replace("\r\n", "\n", $texto))) ?: [];
        $html = array_map(
            static fn (string $parte): string => nl2br(self::comValores(trim($parte), $valores), false),
            $partes
        );
        $abre = $classe === '' ? '<p>' : '<p class="' . self::escapar($classe) . '">';

        return implode('</p>' . $abre, $html);
    }

    /** @param array<string, string> $valores */
    private static function comValores(string $texto, array $valores): string
    {
        return self::comLinks(Marcadores::trocar(self::escapar($texto), array_map(self::escapar(...), $valores)));
    }

    /** A pontuação do fim fica fora do link. */
    private static function comLinks(string $html): string
    {
        return (string) preg_replace_callback(
            '~\b(?:https?://|www\.)[^\s<]+?(?=[.,;:!?)]*(?:\s|<|$))~u',
            static function (array $achado): string {
                $endereco = str_starts_with($achado[0], 'www.') ? 'https://' . $achado[0] : $achado[0];

                return '<a href="' . $endereco . '">' . $achado[0] . '</a>';
            },
            $html
        );
    }

    private static function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
