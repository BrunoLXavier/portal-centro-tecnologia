<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formatos;

/** CEP (RN-136): oito dígitos, com ou sem o traço, guardado como "00000-000". */
final readonly class Cep
{
    public const MENSAGEM = 'Use o formato 00000-000.';

    private function __construct(private string $digitos)
    {
    }

    public static function deTexto(string $texto): ?self
    {
        $texto = trim($texto);
        if (preg_match('/^\d{5}-?\d{3}$/', $texto) !== 1) {
            return null;
        }

        return new self(str_replace('-', '', $texto));
    }

    public function formatado(): string
    {
        return substr($this->digitos, 0, 5) . '-' . substr($this->digitos, 5);
    }
}
