<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Predio;

use Firjan\Component\Centro\Administrator\Dominio\Predio\Coordenador;
use Firjan\Component\Centro\Administrator\Dominio\Predio\Unidade;

/** Porta das unidades e dos coordenadores (RN-42). */
interface RepositorioDoPredio
{
    /** @return list<Unidade> só as publicadas, na ordem da administração */
    public function unidadesPublicadas(): array;

    /** @return list<Coordenador> de todas as unidades, na ordem da administração */
    public function coordenadores(): array;
}
