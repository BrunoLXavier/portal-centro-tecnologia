<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Painel\ContarPendentes;
use Firjan\Component\Centro\Administrator\Infra\Painel\RepositorioDePendentesJoomla;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Os casos de uso do menu e da página Início do painel (RN-162, RN-163), ligados aos adaptadores. */
final class ComposicaoDoPainel
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function contarPendentes(): ContarPendentes
    {
        return new ContarPendentes(new RepositorioDePendentesJoomla($this->banco));
    }
}
