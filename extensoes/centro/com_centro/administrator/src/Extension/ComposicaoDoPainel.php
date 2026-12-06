<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Painel\ConsultarHojeNoPredio;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\ContarPendentes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Infra\Painel\RepositorioDePendentesJoomla;
use Firjan\Component\Centro\Administrator\Infra\Painel\RepositorioDoDiaJoomla;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Os casos de uso do menu e da página Início do painel (RN-162, RN-163), ligados aos adaptadores. */
final class ComposicaoDoPainel
{
    public function __construct(
        private readonly DatabaseInterface $banco,
        private readonly RepositorioDeVisitas $visitas,
        private readonly Relogio $relogio,
    ) {
    }

    public function contarPendentes(): ContarPendentes
    {
        return new ContarPendentes(new RepositorioDePendentesJoomla($this->banco), $this->visitas);
    }

    public function hojeNoPredio(): ConsultarHojeNoPredio
    {
        return new ConsultarHojeNoPredio(new RepositorioDoDiaJoomla($this->banco), $this->relogio);
    }
}
