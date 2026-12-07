<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

/** Uma conta do site como a entrada pela Microsoft precisa vê-la: o id, se está bloqueada e a quem está ligada. */
final readonly class ContaDoSite
{
    public function __construct(public int $id, public bool $bloqueada, public ?string $oid)
    {
    }
}
