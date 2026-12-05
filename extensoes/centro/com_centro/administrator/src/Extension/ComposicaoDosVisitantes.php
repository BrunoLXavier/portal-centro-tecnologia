<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\CadastrarAvulso;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\ConsultarVisitantesDoDia;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\CorrigirVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\GuardarVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\RepositorioDeVisitantes;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Infra\Cifra\CifraSodium;
use Firjan\Component\Centro\Administrator\Infra\Visitantes\RepositorioDeVisitantesJoomla;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Os casos de uso dos visitantes (formulários, fase 4), ligados aos adaptadores; sai de CentroComponent. */
final class ComposicaoDosVisitantes
{
    public function __construct(
        private readonly DatabaseInterface $banco,
        private readonly Relogio $relogio,
    ) {
    }

    public function guardar(): GuardarVisitantes
    {
        return new GuardarVisitantes($this->repositorio(), new CifraSodium());
    }

    public function corrigir(): CorrigirVisitantes
    {
        return new CorrigirVisitantes($this->repositorio(), $this->guardar(), $this->relogio);
    }

    public function doDia(): ConsultarVisitantesDoDia
    {
        return new ConsultarVisitantesDoDia($this->repositorio(), new CifraSodium());
    }

    public function cadastrarAvulso(): CadastrarAvulso
    {
        return new CadastrarAvulso($this->repositorio(), new CifraSodium());
    }

    public function repositorio(): RepositorioDeVisitantes
    {
        return new RepositorioDeVisitantesJoomla($this->banco);
    }

    public function relogio(): Relogio
    {
        return $this->relogio;
    }
}
