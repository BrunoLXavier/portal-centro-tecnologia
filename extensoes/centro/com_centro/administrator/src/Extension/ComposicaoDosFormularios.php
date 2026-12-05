<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjustesDosFormularios;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\RegistroDeCatalogos;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\SalvarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\TetoDoServidorAtual;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\TextosAjustados;
use Firjan\Component\Centro\Administrator\Infra\Formularios\AjustesPeloJoomla;
use Firjan\Component\Centro\Administrator\Infra\Formularios\TetoPeloPhp;
use Firjan\Component\Centro\Administrator\Infra\Formularios\TextosPeloJoomla;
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
        return new ConsultarConfiguracao($this->registro(), $this->ajustes(), $this->teto());
    }

    public function salvar(): SalvarConfiguracao
    {
        return new SalvarConfiguracao($this->registro(), $this->ajustes(), $this->teto(), $this->textos());
    }

    public function registro(): RegistroDeCatalogos
    {
        return new RegistroDeCatalogos([
            Catalogos\PedirVisita::catalogo(),
            Catalogos\PedirEvento::catalogo(),
            Catalogos\SolicitarManutencao::catalogo(),
            Catalogos\PedirAcesso::catalogo(),
            Catalogos\PedidoAdministrativo::catalogo(),
            Catalogos\EnviarNoticia::catalogo(),
            Catalogos\Solicitante::catalogo(),
            Catalogos\Visitantes::catalogo(),
        ]);
    }

    public function teto(): TetoDoServidorAtual
    {
        return new TetoPeloPhp();
    }

    public function ajustes(): AjustesDosFormularios
    {
        return new AjustesPeloJoomla($this->banco);
    }

    public function textos(): TextosAjustados
    {
        return new TextosPeloJoomla($this->banco);
    }
}
