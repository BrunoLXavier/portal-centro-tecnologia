<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formatos;

/**
 * Telefone (RN-136): brasileiro com DDD, "(21) 9999-0000" ou "(21) 99999-0000", ou internacional começando por "+",
 * só com dígitos e espaços, guardado como digitado.
 */
final readonly class Telefone
{
    public const MENSAGEM = 'Use o formato (21) 99999-0000 ou +44 20 7946 0000.';

    private function __construct(private string $formatado)
    {
    }

    /** Null quando não é um telefone brasileiro com DDD nem internacional começando por "+". */
    public static function deTexto(string $texto): ?self
    {
        $texto = trim($texto);
        if (str_starts_with($texto, '+')) {
            // Um espaço entre os grupos: com até 15 dígitos, o texto guardado cabe nos 30 caracteres da coluna.
            $texto = preg_replace(['/^\+ +/', '/ {2,}/'], ['+', ' '], $texto) ?? $texto;
            $digitos = preg_replace('/\D/', '', $texto) ?? '';
            $soDigitosEEspacos = preg_match('/^\+[\d ]+$/', $texto) === 1;

            return $soDigitosEEspacos && strlen($digitos) >= 8 && strlen($digitos) <= 15 ? new self($texto) : null;
        }
        if (preg_match('/^[\d ()\-.]+$/', $texto) !== 1) {
            return null;
        }
        $digitos = preg_replace('/\D/', '', $texto) ?? '';
        $tamanho = strlen($digitos);
        if ($tamanho !== 10 && $tamanho !== 11) {
            return null;
        }

        return new self(
            '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, $tamanho - 6) . '-' . substr($digitos, -4)
        );
    }

    public function formatado(): string
    {
        return $this->formatado;
    }
}
