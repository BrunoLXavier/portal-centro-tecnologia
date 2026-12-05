<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** Os marcadores entre chaves de um texto, como {prazo_dias} (RN-122). */
final class Marcadores
{
    private const PADRAO = '/\{([a-z][a-z0-9_]*)\}/';

    /** @return list<string> os nomes, sem repetir, na ordem em que aparecem */
    public static function doTexto(string $texto): array
    {
        preg_match_all(self::PADRAO, $texto, $achados);

        return array_values(array_unique($achados[1]));
    }

    /**
     * Troca cada marcador pelo seu valor; marcador sem valor fica como está.
     *
     * @param array<string, string> $valores por nome, sem as chaves
     */
    public static function trocar(string $texto, array $valores): string
    {
        return (string) preg_replace_callback(
            self::PADRAO,
            static fn (array $m): string => $valores[$m[1]] ?? $m[0],
            $texto,
        );
    }

    /**
     * O texto de idioma com %d, %s e %1$d trocados pelos marcadores, na ordem do catálogo: o padrão não é copiado.
     *
     * @param list<string> $marcadores
     */
    public static function noPadrao(string $textoDeIdioma, array $marcadores): string
    {
        $posicao = 0;

        return (string) preg_replace_callback(
            '/%(?:(\d+)\$)?[ds]/',
            static function (array $m) use ($marcadores, &$posicao): string {
                $indice = ($m[1] ?? '') !== '' ? (int) $m[1] - 1 : $posicao++;

                return isset($marcadores[$indice]) ? '{' . $marcadores[$indice] . '}' : $m[0];
            },
            $textoDeIdioma,
        );
    }
}
