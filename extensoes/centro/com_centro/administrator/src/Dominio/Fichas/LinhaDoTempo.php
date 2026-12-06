<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Fichas;

/**
 * A linha do tempo da ficha (RN-168): só os momentos que o registro guarda, do mais antigo ao mais novo. Momento sem
 * instante (pedido ainda não aberto, estado nunca mudado) fica de fora.
 */
final class LinhaDoTempo
{
    /**
     * @param list<array{?string, string}> $momentos instante em UTC (aaaa-mm-dd hh:mm:ss) e o que houve
     * @return list<array{string, string}>
     */
    public static function ordenar(array $momentos): array
    {
        $guardados = array_values(array_filter(
            $momentos,
            static fn (array $momento): bool => $momento[0] !== null && $momento[0] !== ''
        ));
        usort($guardados, static fn (array $a, array $b): int => strcmp((string) $a[0], (string) $b[0]));

        return array_map(static fn (array $momento): array => [(string) $momento[0], $momento[1]], $guardados);
    }
}
