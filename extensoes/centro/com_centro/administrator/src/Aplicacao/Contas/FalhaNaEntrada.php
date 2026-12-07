<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

/** RN-178: a entrada pela Microsoft não deu certo. A mensagem é o motivo técnico, para o registro, sem segredo. */
final class FalhaNaEntrada extends \RuntimeException
{
}
