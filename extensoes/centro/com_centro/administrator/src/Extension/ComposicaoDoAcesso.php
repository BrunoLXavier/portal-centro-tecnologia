<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\ApagarDadosVencidos;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\ConsultarMeusAcessos;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\GuardaDoAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\MudarEstadoDoAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\PedirAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\LimitadorDeEnvios;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Infra\Acesso\ArquivosEmDisco;
use Firjan\Component\Centro\Administrator\Infra\Acesso\RepositorioDeAcessosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Cifra\CifraSodium;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDoAcesso;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Os casos de uso do acesso (formulários, fase 3), ligados aos adaptadores; sai de CentroComponent. */
final class ComposicaoDoAcesso
{
    public function __construct(
        private readonly DatabaseInterface $banco,
        private readonly LimitadorDeEnvios $limitador,
        private readonly Relogio $relogio,
    ) {
    }

    public function pedir(): PedirAcesso
    {
        return new PedirAcesso(
            $this->guarda(),
            $this->limitador,
            $this->relogio,
            ComposicaoDosAvisos::seguranca(),
            (new ComposicaoDosFormularios($this->banco))->consultar(),
            ComposicaoDosOutros::respostas()
        );
    }

    public function mudarEstado(): MudarEstadoDoAcesso
    {
        return new MudarEstadoDoAcesso(
            new RepositorioDeAcessosJoomla($this->banco),
            $this->relogio,
            (new ComposicaoDosModelos($this->banco))->apagarValores()
        );
    }

    public function meusAcessos(): ConsultarMeusAcessos
    {
        return new ConsultarMeusAcessos(new RepositorioDeAcessosJoomla($this->banco));
    }

    public function apagarDadosVencidos(): ApagarDadosVencidos
    {
        return new ApagarDadosVencidos(
            new RepositorioDeAcessosJoomla($this->banco),
            new ArquivosEmDisco($this->banco),
            $this->relogio
        );
    }

    public function guarda(): GuardaDoAcesso
    {
        return new GuardaDoAcesso(
            new RepositorioDeAcessosJoomla($this->banco),
            new ArquivosEmDisco($this->banco),
            new CifraSodium(),
            new DetalhesDoAcesso($this->banco)
        );
    }
}
