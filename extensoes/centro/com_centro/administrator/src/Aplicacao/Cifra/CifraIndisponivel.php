<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Cifra;

use RuntimeException;

/** O site está sem a chave da cifra (CENTRO_CHAVE_CIFRA). A mensagem nunca leva dado pessoal. */
final class CifraIndisponivel extends RuntimeException
{
}
