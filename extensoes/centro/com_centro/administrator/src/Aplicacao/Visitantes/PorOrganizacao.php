<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

/**
 * RN-182: a lista da recepção e a ficha do pedido agrupam os visitantes pela organização, na ordem em que ela aparece
 * primeiro, com os sem organização no fim. Dentro do grupo, a ordem de antes fica.
 */
final class PorOrganizacao
{
    /**
     * @template T of VisitanteDoDia|VisitanteGravado
     * @param list<T> $visitantes
     * @return list<array{string, list<T>}> a organização ('' para sem organização) e os visitantes dela
     */
    public static function agrupar(array $visitantes): array
    {
        $grupos = [];
        $sem = [];
        foreach ($visitantes as $visitante) {
            $nome = trim($visitante->empresa);
            if ($nome === '') {
                $sem[] = $visitante;
                continue;
            }
            $grupos[mb_strtolower($nome)] ??= [$nome, []];
            $grupos[mb_strtolower($nome)][1][] = $visitante;
        }
        $lista = array_values($grupos);
        if ($sem !== []) {
            $lista[] = ['', $sem];
        }

        return $lista;
    }
}
