<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formularios;

/** Confere um valor enviado contra o obrigatório e os limites efetivos do campo (RN-120). */
final class ConferenciaDoCampo
{
    public const OBRIGATORIO = 'Preencha este campo.';

    /** @param list<int> $tamanhos os bytes de cada arquivo, nos campos de anexo */
    public static function erro(CampoEfetivo $campo, mixed $valor, array $tamanhos): ?string
    {
        $vazio = $campo->catalogo->tipo === TipoDeCampo::Anexo ? $tamanhos === [] : self::vazio($valor);
        if ($vazio) {
            return $campo->obrigatorio ? self::OBRIGATORIO : null;
        }

        return match ($campo->catalogo->tipo) {
            TipoDeCampo::Texto, TipoDeCampo::TextoLongo => self::texto($campo->limites, $valor),
            TipoDeCampo::Numero => self::numero($campo->limites, $valor),
            TipoDeCampo::Anexo => self::anexo($campo->limites, $tamanhos),
            default => null,
        };
    }

    private static function vazio(mixed $valor): bool
    {
        if (is_array($valor)) {
            return array_filter($valor, static fn (mixed $item) => !self::vazio($item)) === [];
        }

        return !is_scalar($valor) || trim((string) $valor) === '';
    }

    private static function texto(Limites $limites, mixed $valor): ?string
    {
        $maximo = $limites->caracteres;
        if ($maximo === null || !is_scalar($valor) || mb_strlen(trim((string) $valor)) <= $maximo) {
            return null;
        }

        return "Use até {$maximo} caracteres.";
    }

    private static function numero(Limites $limites, mixed $valor): ?string
    {
        if (!is_numeric($valor)) {
            return null;
        }
        $numero = (float) $valor;
        $abaixo = $limites->minimo !== null && $numero < $limites->minimo;
        $acima = $limites->maximo !== null && $numero > $limites->maximo;
        if (!$abaixo && !$acima) {
            return null;
        }

        return match (true) {
            $limites->minimo !== null && $limites->maximo !== null
                => "Use um número de {$limites->minimo} a {$limites->maximo}.",
            $limites->minimo !== null => "Use um número a partir de {$limites->minimo}.",
            default => "Use um número até {$limites->maximo}.",
        };
    }

    /** @param list<int> $tamanhos */
    private static function anexo(Limites $limites, array $tamanhos): ?string
    {
        $arquivos = $limites->arquivos;
        $bytes = $limites->megabytes === null ? null : $limites->megabytes * TetoDoServidor::BYTES_POR_MEGABYTE;
        $demais = ($arquivos !== null && count($tamanhos) > $arquivos)
            || ($bytes !== null && max($tamanhos) > $bytes);
        if (!$demais) {
            return null;
        }

        $quantos = $arquivos === null ? 'arquivos' : "até {$arquivos} arquivos";

        return $limites->megabytes === null ? "Mande {$quantos}." : "Mande {$quantos} de até {$limites->megabytes} MB.";
    }
}
