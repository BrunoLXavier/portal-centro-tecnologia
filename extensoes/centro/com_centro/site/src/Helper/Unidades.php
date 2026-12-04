<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;

\defined('_JEXEC') or die;

/** Unidade solicitante nos formulários do site: as unidades de "Quem está no prédio" (RN-42, chamados 59 e 65). */
final class Unidades
{
    /** @return list<array{valor: string, texto: string}> */
    public static function paraEscolha(): array
    {
        return array_map(
            static fn (Unidade $unidade): array => ['valor' => (string) $unidade->id, 'texto' => $unidade->nome],
            CentroComponent::instancia()->unidadesDoPredio()
        );
    }
}
