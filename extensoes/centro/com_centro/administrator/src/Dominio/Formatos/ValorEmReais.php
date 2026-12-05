<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formatos;

/**
 * Valor em reais maior que zero (RN-136): aceita "1.250,00", "1250,5", "1250" e o mesmo com "R$" na frente; o ponto
 * separa milhares e a vírgula, os centavos. Guardado como hoje, "1250.00", que a ficha mostra como "R$ 1.250,00".
 */
final readonly class ValorEmReais
{
    public const MENSAGEM = 'Informe o valor em reais, maior que zero, como 1.250,00.';

    private function __construct(public int $centavos)
    {
    }

    public static function deTexto(string $texto): ?self
    {
        $limpo = trim(preg_replace('/^R\$\s*/i', '', trim($texto)) ?? '');
        // Até 12 dígitos nos reais: o valor em centavos cabe no inteiro do PHP.
        $comMilhares = preg_match('/^\d{1,3}(\.\d{3}){1,3}(,\d{1,2})?$/', $limpo) === 1;
        if (!$comMilhares && preg_match('/^\d{1,12}(,\d{1,2})?$/', $limpo) !== 1) {
            return null;
        }
        [$reais, $fracao] = array_pad(explode(',', str_replace('.', '', $limpo)), 2, '');
        $centavos = (int) $reais * 100 + (int) str_pad($fracao, 2, '0');

        return $centavos > 0 ? new self($centavos) : null;
    }

    public function decimal(): string
    {
        return number_format($this->centavos / 100, 2, '.', '');
    }
}
