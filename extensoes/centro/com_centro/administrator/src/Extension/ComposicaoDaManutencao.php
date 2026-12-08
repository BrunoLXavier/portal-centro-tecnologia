<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\ConsultarMinhasSolicitacoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\MudarEstadoDaManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\PedirManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\RepositorioDeManutencao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Infra\Manutencao\RepositorioDeManutencaoJoomla;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Os casos de uso da manutenção (formulários, fase 2), ligados aos adaptadores; sai de CentroComponent. */
final class ComposicaoDaManutencao
{
    public function __construct(
        private readonly DatabaseInterface $banco,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
    ) {
    }

    public function pedir(): PedirManutencao
    {
        return new PedirManutencao(
            $this->repositorio(),
            $this->limitador,
            $this->relogio,
            ComposicaoDosAvisos::manutencao(),
            (new ComposicaoDosFormularios($this->banco))->consultar(),
            ComposicaoDosOutros::respostas()
        );
    }

    public function mudarEstado(): MudarEstadoDaManutencao
    {
        return new MudarEstadoDaManutencao($this->repositorio(), $this->relogio);
    }

    public function minhasSolicitacoes(): ConsultarMinhasSolicitacoes
    {
        return new ConsultarMinhasSolicitacoes($this->repositorio());
    }

    public function repositorio(): RepositorioDeManutencao
    {
        return new RepositorioDeManutencaoJoomla($this->banco);
    }
}
