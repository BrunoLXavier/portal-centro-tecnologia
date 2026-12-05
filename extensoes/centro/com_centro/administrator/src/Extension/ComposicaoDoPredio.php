<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\CargoDaConta;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\ConsultarContatos;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\ConsultarQuemEstaNoPredio;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;

\defined('_JEXEC') or die;

/** Os casos de uso do prédio (Contatos, RN-143; cargo da conta, RN-145), ligados ao repositório; sai de CentroComponent. */
final class ComposicaoDoPredio
{
    public function __construct(private readonly RepositorioDoPredio $repositorio)
    {
    }

    /** Página Contatos e bloco Contatos da página inicial (6.5, RN-142, RN-143). */
    public function consultarContatos(): ConsultarContatos
    {
        return new ConsultarContatos(new ConsultarQuemEstaNoPredio($this->repositorio));
    }

    /** O cargo e a coordenação que valem para a conta, pelo e-mail do gestor (RN-144, RN-145). */
    public function cargoDaConta(): CargoDaConta
    {
        return new CargoDaConta($this->repositorio);
    }
}
