<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Dominio\Visitas;

use DomainException;

/** RN-10: a passagem pedida não existe no fluxo de estados. */
final class TransicaoInvalida extends DomainException
{
}
