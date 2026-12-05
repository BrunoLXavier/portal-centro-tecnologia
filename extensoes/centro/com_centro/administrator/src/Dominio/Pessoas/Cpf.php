<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Pessoas;

/** CPF com os dígitos verificadores conferidos (RN-86). Só sai inteiro por formatado(); listas usam finais(). */
final readonly class Cpf
{
    private function __construct(private string $digitos)
    {
    }

    /** Aceita com ou sem pontuação; null para tamanho errado, onze dígitos iguais ou dígito verificador errado. */
    public static function deTexto(string $texto): ?self
    {
        $digitos = preg_replace('/\D/', '', $texto) ?? '';
        if (strlen($digitos) !== 11 || preg_match('/^(\d)\1{10}$/', $digitos) === 1) {
            return null;
        }
        if (
            self::verificador($digitos, 9) !== (int) $digitos[9]
            || self::verificador($digitos, 10) !== (int) $digitos[10]
        ) {
            return null;
        }

        return new self($digitos);
    }

    public function digitos(): string
    {
        return $this->digitos;
    }

    public function formatado(): string
    {
        return substr($this->digitos, 0, 3) . '.' . substr($this->digitos, 3, 3) . '.'
            . substr($this->digitos, 6, 3) . '-' . substr($this->digitos, 9, 2);
    }

    public function finais(): string
    {
        return substr($this->digitos, 9, 2);
    }

    public function mascarado(): string
    {
        return self::mascaraDosFinais($this->finais());
    }

    /** A máscara a partir dos dois últimos dígitos guardados, para quem não decifra (RF-56). */
    public static function mascaraDosFinais(string $finais): string
    {
        return '•••.•••.•••-' . $finais;
    }

    private static function verificador(string $digitos, int $quantos): int
    {
        $soma = 0;
        for ($i = 0; $i < $quantos; $i++) {
            $soma += (int) $digitos[$i] * ($quantos + 1 - $i);
        }
        $resto = ($soma * 10) % 11;

        return $resto === 10 ? 0 : $resto;
    }
}
