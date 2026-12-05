<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\PaginaInicial;

use Closure;

/**
 * Os blocos da página inicial a partir dos módulos da posição "inicio" (ADR 0010): cada módulo com o título à mostra
 * abre um bloco (RN-149), com o título, a frase da Nota e a âncora do título (RN-150); o menu do site tem os mesmos
 * blocos, na mesma ordem (RN-126). O módulo com o título oculto continua o bloco de cima e fica fora do menu.
 */
final class BlocosDaPagina
{
    /** Classe de cada bloco pelo leiaute do módulo: o CSS do tema vem de antes do ADR 0010. */
    private const CLASSES = [
        'centro:destaques' => 'bloco-noticias',
        'centro:numeros' => 'bloco-numeros',
        'centro:predio' => 'bloco-predio',
        'centro:participe' => 'bloco-participe',
    ];

    /**
     * @param list<array{id: int, titulo: string, mostraTitulo: bool, nota: string, leiaute: string}> $modulos na
     *        ordem do Gerenciador de módulos
     * @param Closure(string): string $paraEndereco o título sem acentos, em minúsculas, com hífens
     * @return array<int, array{titulo: string, nota: string, ancora: string, classe: string}> pelo id do módulo
     */
    public static function montar(array $modulos, Closure $paraEndereco): array
    {
        $blocos = [];
        foreach ($modulos as $modulo) {
            if (!$modulo['mostraTitulo']) {
                continue;
            }
            $blocos[$modulo['id']] = [
                'titulo' => $modulo['titulo'],
                'nota' => $modulo['nota'],
                'ancora' => self::ancora($paraEndereco($modulo['titulo']), array_column($blocos, 'ancora')),
                'classe' => self::CLASSES[$modulo['leiaute']] ?? '',
            ];
        }

        return $blocos;
    }

    /**
     * @param array<int, array{titulo: string, nota: string, ancora: string, classe: string}> $blocos
     * @return list<array{titulo: string, ancora: string}>
     */
    public static function menu(array $blocos): array
    {
        return array_values(array_map(
            static fn (array $bloco): array => ['titulo' => $bloco['titulo'], 'ancora' => $bloco['ancora']],
            $blocos
        ));
    }

    /**
     * A âncora repetida ganha -2, -3 (RN-150); título que não vira endereço fica "bloco".
     *
     * @param list<string> $usadas
     */
    public static function ancora(string $base, array $usadas): string
    {
        $base = $base === '' ? 'bloco' : $base;
        $ancora = $base;
        for ($n = 2; \in_array($ancora, $usadas, true); $n++) {
            $ancora = $base . '-' . $n;
        }

        return $ancora;
    }
}
