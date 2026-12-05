<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/** O texto breve de cada tipo, mostrado sob o nome no pedido e gerido no painel (RN-106). */
interface TextosDosTipos
{
    /** @return array<string, string> texto por valor do tipo; tipo sem texto fica de fora */
    public function todos(): array;

    public function gravar(TipoAdministrativo $tipo, string $texto): void;
}
