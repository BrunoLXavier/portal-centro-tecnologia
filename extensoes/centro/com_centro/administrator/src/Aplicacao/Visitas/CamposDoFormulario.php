<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** Leitura dos campos que chegam do site: texto aparado, IDs positivos, Sim e Não, data e hora do calendário. */
final class CamposDoFormulario
{
    /** @param array<string, mixed> $campos */
    public static function texto(array $campos, string $nome): string
    {
        $valor = $campos[$nome] ?? '';

        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    /** @param array<string, mixed> $campos */
    public static function inteiro(array $campos, string $nome): int
    {
        $valor = $campos[$nome] ?? null;

        return is_numeric($valor) ? (int) $valor : 0;
    }

    /** @param array<string, mixed> $campos */
    public static function id(array $campos, string $nome): ?int
    {
        $id = self::inteiro($campos, $nome);

        return $id > 0 ? $id : null;
    }

    /**
     * @param array<string, mixed> $campos
     * @return ?bool nulo quando a pessoa não respondeu
     */
    public static function simOuNao(array $campos, string $nome): ?bool
    {
        return match (self::texto($campos, $nome)) {
            '1' => true,
            '0' => false,
            default => null,
        };
    }

    /**
     * O calendário mostra e envia dd/mm/aaaa hh:mm (chamado 57, RN-13); por dentro, aaaa-mm-dd hh:mm. Texto que
     * não se lê volta como veio, para a conferência recusar.
     */
    public static function instante(string $texto): string
    {
        return preg_match('#^(\d{2})/(\d{2})/(\d{4}) (\d{2}:\d{2})$#', $texto, $partes) === 1
            ? "{$partes[3]}-{$partes[2]}-{$partes[1]} {$partes[4]}"
            : $texto;
    }
}
