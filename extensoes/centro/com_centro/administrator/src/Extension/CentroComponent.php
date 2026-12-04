<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\ManterOpcao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\ResolverSugestao;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\MudarEstadoDeVisitas;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RegistrarVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Relogio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeVisitas;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use RuntimeException;

\defined('_JEXEC') or die;

/** Entrega os casos de uso já ligados aos adaptadores escolhidos no services/provider.php. */
final class CentroComponent extends MVCComponent
{
    private RepositorioDeOpcoes $repositorioDeOpcoes;
    private RepositorioDeVisitas $repositorioDeVisitas;
    private Relogio $relogio;

    /** Para quem está fora do componente, como o campo listacentro num formulário de outro componente. */
    public static function instancia(): self
    {
        $componente = Factory::getApplication()->bootComponent('com_centro');
        if (!$componente instanceof self) {
            throw new RuntimeException('O com_centro não está instalado.');
        }

        return $componente;
    }

    public function ligarRepositorioDeOpcoes(RepositorioDeOpcoes $repositorio): void
    {
        $this->repositorioDeOpcoes = $repositorio;
    }

    public function repositorioDeOpcoes(): RepositorioDeOpcoes
    {
        return $this->repositorioDeOpcoes;
    }

    public function manterOpcao(): ManterOpcao
    {
        return new ManterOpcao($this->repositorioDeOpcoes);
    }

    public function resolverSugestao(): ResolverSugestao
    {
        return new ResolverSugestao($this->repositorioDeOpcoes);
    }

    public function ligarVisitas(RepositorioDeVisitas $repositorio, Relogio $relogio): void
    {
        $this->repositorioDeVisitas = $repositorio;
        $this->relogio = $relogio;
    }

    public function repositorioDeVisitas(): RepositorioDeVisitas
    {
        return $this->repositorioDeVisitas;
    }

    public function relogio(): Relogio
    {
        return $this->relogio;
    }

    /** Lida a cada uso, porque a administração muda o horário nas opções do site (RF-02). */
    public function gradeDeHorarios(): GradeDeHorarios
    {
        $opcoes = ComponentHelper::getParams('com_centro');
        $dias = $opcoes->get('dias_com_visitas', [1, 2, 3, 4, 5]);

        return new GradeDeHorarios(
            (string) $opcoes->get('abertura', '08:00'),
            (string) $opcoes->get('fechamento', '18:00'),
            array_values(array_map('intval', is_array($dias) ? $dias : explode(',', (string) $dias)))
        );
    }

    public function registrarVisita(): RegistrarVisita
    {
        return new RegistrarVisita($this->repositorioDeVisitas, $this->gradeDeHorarios(), new DetectorDeConflito());
    }

    public function mudarEstadoDeVisitas(): MudarEstadoDeVisitas
    {
        return new MudarEstadoDeVisitas($this->repositorioDeVisitas);
    }
}
