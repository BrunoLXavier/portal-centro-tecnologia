<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Contas\EntrarComMicrosoft;
use Firjan\Component\Centro\Administrator\Aplicacao\Contas\ProvedorDeIdentidade;
use Firjan\Component\Centro\Administrator\Infra\Contas\ContasDoSiteJoomla;
use Firjan\Component\Centro\Administrator\Infra\Contas\EntraOpenId;
use Joomla\Database\DatabaseInterface;
use Joomla\Http\HttpFactory;

\defined('_JEXEC') or die;

/** Entrar com a conta da Firjan (ADR 0014): o caso de uso, a Microsoft e as contas do Joomla, ligados. */
final class ComposicaoDasContas
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function provedor(): ProvedorDeIdentidade
    {
        return EntraOpenId::doAmbiente((new HttpFactory())->getHttp());
    }

    public function entrar(): EntrarComMicrosoft
    {
        return new EntrarComMicrosoft($this->contas(), $this->provedor()->diretorio());
    }

    public function contas(): ContasDoSiteJoomla
    {
        return new ContasDoSiteJoomla($this->banco);
    }
}
