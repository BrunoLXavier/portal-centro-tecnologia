<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Formatos;

use DateTimeImmutable;

/**
 * As datas da viagem que não podem ser (RN-138): a ida no passado, a volta antes da ida, o passaporte que vence antes
 * da volta e o nascimento no futuro. Os avisos (boleto vencido, ida hoje) ficam no navegador: não recusam.
 */
final class ConferenciaDeDatas
{
    /**
     * @param array<string, string> $datas aaaa-mm-dd por nome de campo; as que faltam não se conferem
     * @return array<string, string> mensagem por nome de campo
     */
    public static function erros(array $datas, DateTimeImmutable $hoje): array
    {
        $dia = $hoje->format('Y-m-d');
        $ida = $datas['data_ida'] ?? '';
        $volta = $datas['data_volta'] ?? '';
        $erros = [];
        if ($ida !== '' && $ida < $dia) {
            $erros['data_ida'] = 'A ida já passou. Escolha uma data a partir de hoje.';
        }
        if ($ida !== '' && $volta !== '' && $volta < $ida) {
            $erros['data_volta'] = 'A volta é antes da ida (' . self::brasileira($ida) . ').';
        }
        $validade = $datas['passaporte_validade'] ?? '';
        $fim = $volta !== '' ? $volta : $ida;
        if ($validade !== '' && $fim !== '' && $validade < $fim) {
            $erros['passaporte_validade'] = 'O passaporte vence antes da volta.';
        }
        if (($datas['nascimento'] ?? '') > $dia) {
            $erros['nascimento'] = 'O nascimento não pode ser no futuro.';
        }

        return $erros;
    }

    private static function brasileira(string $data): string
    {
        return implode('/', array_reverse(explode('-', $data)));
    }
}
