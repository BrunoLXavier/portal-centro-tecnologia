<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitantes;

/**
 * O código que deixa quem pediu sem login corrigir os visitantes (RN-100): 8 caracteres, sem letras e números que
 * se confundem, mostrado como XXXX-XXXX. O site guarda só o resumo, como uma senha.
 */
final class CodigoDeCorrecao
{
    private const ALFABETO = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    public const MAXIMO_DE_TENTATIVAS = 5;
    public const MINUTOS_DE_BLOQUEIO = 60;

    public static function novo(): string
    {
        $codigo = '';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= self::ALFABETO[random_int(0, strlen(self::ALFABETO) - 1)];
        }

        return substr($codigo, 0, 4) . '-' . substr($codigo, 4);
    }

    public static function resumo(string $codigo): string
    {
        return password_hash(self::normalizado($codigo), PASSWORD_DEFAULT);
    }

    public static function confere(string $digitado, string $resumo): bool
    {
        return password_verify(self::normalizado($digitado), $resumo);
    }

    /** Maiúsculas, sem o hífen e sem espaços: "k7qm 2xpa" vale como "K7QM-2XPA". */
    private static function normalizado(string $codigo): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $codigo) ?? '');
    }
}
