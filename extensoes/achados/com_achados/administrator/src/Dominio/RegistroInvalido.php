<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Dominio;

use DomainException;

/** Registro recusado por uma regra do achado; a mensagem é a chave do motivo, traduzida por quem mostra. */
final class RegistroInvalido extends DomainException
{
}
