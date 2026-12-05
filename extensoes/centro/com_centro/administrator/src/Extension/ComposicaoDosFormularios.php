<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjustesDosFormularios;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\RegistroDeCatalogos;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\SalvarConfiguracao;
use Firjan\Component\Centro\Administrator\Infra\Formularios\AjustesPeloJoomla;
use Firjan\Component\Centro\Administrator\Infra\Formularios\TetoPeloPhp;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** A configuração dos formulários (ADR 0008), ligada aos adaptadores; sai de CentroComponent. */
final class ComposicaoDosFormularios
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function consultar(): ConsultarConfiguracao
    {
        return new ConsultarConfiguracao($this->registro(), $this->ajustes(), new TetoPeloPhp());
    }

    public function salvar(): SalvarConfiguracao
    {
        return new SalvarConfiguracao($this->registro(), $this->ajustes(), new TetoPeloPhp());
    }

    public function registro(): RegistroDeCatalogos
    {
        return new RegistroDeCatalogos([]);
    }

    public function ajustes(): AjustesDosFormularios
    {
        return new AjustesPeloJoomla($this->banco);
    }
}
