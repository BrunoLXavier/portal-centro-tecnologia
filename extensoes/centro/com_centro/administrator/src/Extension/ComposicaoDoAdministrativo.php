<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\TextosDosTipos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegistroDeCaminhos;
use Firjan\Component\Centro\Administrator\Infra\Administrativo\TextosDosTiposJoomla;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * Os casos de uso do pedido administrativo (formulários, fase 5), ligados aos adaptadores; sai de CentroComponent.
 * Os caminhos registrados aqui são os tipos que o site já atende (RN-107).
 */
final class ComposicaoDoAdministrativo
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function caminhos(): RegistroDeCaminhos
    {
        return new RegistroDeCaminhos();
    }

    public function textos(): TextosDosTipos
    {
        return new TextosDosTiposJoomla($this->banco);
    }
}
