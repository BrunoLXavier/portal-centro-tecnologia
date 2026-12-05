<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Formularios;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoAjustado;

/** Onde ficam os textos que a administração mudou, por formulário ou bloco comum (RN-121). */
interface TextosAjustados
{
    /** @return list<TextoAjustado> */
    public function doFormulario(string $formulario): array;

    /**
     * Troca todos os textos mudados do formulário, numa transação.
     *
     * @param list<TextoAjustado> $textos
     */
    public function substituir(string $formulario, array $textos): void;

    public function ultimaMudanca(string $formulario): ?TextoAjustado;
}
