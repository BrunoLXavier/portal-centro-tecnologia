<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

use RuntimeException;

/** O conversor não devolveu o PDF (fora do ar, demorou mais de 30 s ou recusou o Word); RN-156. */
final class ConversaoFalhou extends RuntimeException
{
}
