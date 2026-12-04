<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Administrativo;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;

/** Um pedido em "Meus pedidos administrativos" (RN-63, RN-96): número, tipo, envio, estado e o texto do financeiro. */
final readonly class AdministrativoResumido
{
    public function __construct(
        public int $numero,
        public TipoAdministrativo $tipo,
        public DateTimeImmutable $enviadoEm,
        public EstadoAdministrativo $estado,
        public ?string $texto,
    ) {
    }
}
