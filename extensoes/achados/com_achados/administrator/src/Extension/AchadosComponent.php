<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Extension;

use Blx\Component\Achados\Administrator\Aplicacao\ApagarImagensVencidas;
use Blx\Component\Achados\Administrator\Aplicacao\Comentar;
use Blx\Component\Achados\Administrator\Aplicacao\MudarEstado;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\ArmazemDeImagens;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Auditoria;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Listas;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Parametros;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\RepositorioDeAchados;
use Blx\Component\Achados\Administrator\Aplicacao\RegistrarAchado;
use Blx\Component\Achados\Administrator\Infra\ConsultaDeAchados;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use RuntimeException;

\defined('_JEXEC') or die;

/** Entrega os casos de uso já ligados aos adaptadores escolhidos no services/provider.php. */
final class AchadosComponent extends MVCComponent
{
    private Parametros $parametros;
    private Listas $listas;
    private Auditoria $auditoria;
    private RepositorioDeAchados $repositorio;
    private ArmazemDeImagens $armazem;
    private ConsultaDeAchados $consulta;

    /** Para o plugin de sistema, a tarefa agendada e quem estiver fora do componente. */
    public static function instancia(): self
    {
        $componente = Factory::getApplication()->bootComponent('com_achados');
        if (!$componente instanceof self) {
            throw new RuntimeException('O com_achados não está instalado.');
        }

        return $componente;
    }

    public function ligar(Parametros $parametros, Listas $listas, Auditoria $auditoria): void
    {
        $this->parametros = $parametros;
        $this->listas = $listas;
        $this->auditoria = $auditoria;
    }

    public function ligarArmazenamento(
        RepositorioDeAchados $repositorio,
        ArmazemDeImagens $armazem,
        ConsultaDeAchados $consulta
    ): void {
        $this->repositorio = $repositorio;
        $this->armazem = $armazem;
        $this->consulta = $consulta;
    }

    /** Leituras das telas e do botão. */
    public function consulta(): ConsultaDeAchados
    {
        return $this->consulta;
    }

    public function parametros(): Parametros
    {
        return $this->parametros;
    }

    public function listas(): Listas
    {
        return $this->listas;
    }

    public function armazem(): ArmazemDeImagens
    {
        return $this->armazem;
    }

    public function registrarAchado(): RegistrarAchado
    {
        return new RegistrarAchado($this->repositorio, $this->armazem, $this->parametros, $this->auditoria);
    }

    public function mudarEstado(): MudarEstado
    {
        return new MudarEstado($this->repositorio, $this->auditoria);
    }

    public function comentar(): Comentar
    {
        return new Comentar($this->repositorio, $this->auditoria);
    }

    public function apagarImagensVencidas(): ApagarImagensVencidas
    {
        return new ApagarImagensVencidas($this->repositorio, $this->armazem, $this->parametros);
    }
}
