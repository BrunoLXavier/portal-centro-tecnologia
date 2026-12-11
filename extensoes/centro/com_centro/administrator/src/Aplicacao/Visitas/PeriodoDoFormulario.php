<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/**
 * RN-199 (altera RN-184): o site pede uma lista de dias, cada um com Data, Começa e Termina. Os dias voltam ao
 * formulário em ordem de data; dias_em leva início e fim de cada dia (aaaa-mm-dd hh:mm, vazios quando o dia não se
 * lê, para a conferência dizer qual) e inicio_em e fim_em são o começo do primeiro dia e o fim do último.
 */
final class PeriodoDoFormulario
{
    /**
     * @param array<string, mixed> $dados como vieram do formulário
     * @return array<string, mixed> com dias, dias_em, inicio_em e fim_em montados
     */
    public static function juntar(array $dados): array
    {
        $dias = array_values(array_filter(
            array_map(self::linha(...), is_array($dados['dias'] ?? null) ? $dados['dias'] : []),
            static fn (array $dia): bool => implode('', $dia) !== ''
        ));
        // Em ordem de data; os sem data ficam no fim, para a conferência apontá-los.
        usort($dias, static fn (array $a, array $b): int => [$a['data'] === '', $a['data'], $a['hora_inicio']]
            <=> [$b['data'] === '', $b['data'], $b['hora_inicio']]);
        $dados['dias'] = $dias;
        $dados['dias_em'] = array_map(static fn (array $dia): array => [
            self::instante($dia['data'], $dia['hora_inicio']),
            self::instante($dia['data'], $dia['hora_fim']),
        ], $dias);
        $dados['inicio_em'] = $dados['dias_em'][0][0] ?? '';
        $dados['fim_em'] = $dados['dias_em'] === [] ? '' : $dados['dias_em'][count($dados['dias_em']) - 1][1];

        return $dados;
    }

    /** @return array{data: string, hora_inicio: string, hora_fim: string} */
    private static function linha(mixed $linha): array
    {
        $linha = is_array($linha) ? $linha : [];

        return [
            'data' => self::dia($linha['data'] ?? '') ?? '',
            'hora_inicio' => self::hora($linha['hora_inicio'] ?? ''),
            'hora_fim' => self::hora($linha['hora_fim'] ?? ''),
        ];
    }

    /** A data em aaaa-mm-dd, de dd/mm/aaaa ou já em aaaa-mm-dd; nula quando não é uma data. */
    private static function dia(mixed $texto): ?string
    {
        $texto = is_string($texto) ? trim($texto) : '';
        if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $texto, $partes) === 1) {
            $texto = "{$partes[3]}-{$partes[2]}-{$partes[1]}";
        }
        $dia = \DateTimeImmutable::createFromFormat('!Y-m-d', $texto);

        return $dia !== false && $dia->format('Y-m-d') === $texto ? $texto : null;
    }

    private static function hora(mixed $hora): string
    {
        return is_string($hora) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) === 1 ? $hora : '';
    }

    /** Sem data ou hora válida, vazio: a conferência dos dias pede o que falta (RN-199). */
    private static function instante(string $dia, string $hora): string
    {
        return $dia !== '' && $hora !== '' ? "{$dia} {$hora}" : '';
    }
}
