<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Predio;

/** RN-42: uma unidade do prédio, na ordem da administração. */
final readonly class Unidade
{
    public function __construct(
        public int $id,
        public string $nome,
        public TipoDeUnidade $tipo,
        public string $competencias,
    ) {
    }
}
