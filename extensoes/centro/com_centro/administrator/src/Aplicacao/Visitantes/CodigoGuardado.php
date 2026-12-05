<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitantes;

use DateTimeImmutable;

/** O resumo do código de correção de um pedido, as tentativas erradas e o fim do pedido (RN-100). */
final readonly class CodigoGuardado
{
    public function __construct(
        public string $resumo,
        public int $tentativas,
        public ?DateTimeImmutable $bloqueadoAte,
        public DateTimeImmutable $fimDoPedido,
    ) {
    }
}
