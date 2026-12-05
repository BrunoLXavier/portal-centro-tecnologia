<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\Ajuste;

/** Onde ficam os ajustes da administração, por formulário ou bloco comum (ADR 0008). */
interface AjustesDosFormularios
{
    /** @return list<Ajuste> */
    public function doFormulario(string $formulario): array;

    /**
     * Troca todos os ajustes do formulário, numa transação.
     *
     * @param list<Ajuste> $ajustes
     */
    public function substituir(string $formulario, array $ajustes): void;

    public function ultimaMudanca(string $formulario): ?Ajuste;
}
