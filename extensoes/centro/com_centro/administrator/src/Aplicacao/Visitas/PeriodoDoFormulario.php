<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/**
 * RN-184: o site pede Data, Começa e Termina e, quando termina noutro dia, a Data do fim; o pedido continua gravando
 * inicio_em e fim_em (aaaa-mm-dd hh:mm), conferidos pelas regras do período de sempre (RN-13). As datas voltam ao
 * formulário em aaaa-mm-dd, porque o calendário do Joomla lê dd/mm/aaaa como mês e dia.
 */
final class PeriodoDoFormulario
{
    /**
     * @param array<string, mixed> $dados como vieram do formulário
     * @return array<string, mixed> com inicio_em e fim_em montados; sem data, como vieram
     */
    public static function juntar(array $dados): array
    {
        $data = self::dia($dados['data'] ?? '');
        if ($data === null) {
            return $dados;
        }
        $outroDia = (string) ($dados['outro_dia'] ?? '') === '1';
        $dataDoFim = $outroDia ? self::dia($dados['data_fim'] ?? '') : $data;
        $dados['data'] = $data;
        $dados['data_fim'] = $outroDia ? (string) $dataDoFim : '';
        $dados['inicio_em'] = self::instante($data, $dados['hora_inicio'] ?? '');
        $dados['fim_em'] = $dataDoFim === null ? '' : self::instante($dataDoFim, $dados['hora_fim'] ?? '');

        return $dados;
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

    /** Sem hora válida, vazio: a conferência do período pede a data e a hora (RN-13). */
    private static function instante(string $dia, mixed $hora): string
    {
        return is_string($hora) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $hora) === 1 ? "{$dia} {$hora}" : '';
    }
}
