<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\ManterOpcao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\ResolverSugestao;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use RuntimeException;

\defined('_JEXEC') or die;

/** Entrega os casos de uso já ligados aos adaptadores escolhidos no services/provider.php. */
final class CentroComponent extends MVCComponent
{
    private RepositorioDeOpcoes $repositorioDeOpcoes;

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
}
