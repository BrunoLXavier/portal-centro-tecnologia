<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\ConsultarConfiguracao;
use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RepositorioDeOpcoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Predio\RepositorioDoPredio;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\OpcoesDoPedido;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\GradeDeHorarios;
use Firjan\Component\Centro\Administrator\Infra\Listas\DetalhesDaAlimentacao;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * As opções de Pedir visita e Pedir evento, lidas a cada uso: grade (RF-02), alimentações que pedem dados contábeis
 * (RN-28) e centros de custo ativos com as ligações às unidades e aos gestores (RN-135, RN-137), itens contábeis e
 * classes de valor (RN-148). Fora do CentroComponent para ele não passar de 300 linhas.
 */
final class ComposicaoDoPedido
{
    public static function opcoes(
        GradeDeHorarios $grade,
        RepositorioDeOpcoes $opcoes,
        ConsultarConfiguracao $configuracao,
        RepositorioDoPredio $predio
    ): OpcoesDoPedido {
        $contabeis = (new DetalhesDaAlimentacao(Factory::getContainer()->get(DatabaseInterface::class)))
            ->quePedemContabeis();
        $ids = static fn (Lista $lista): array => array_map(
            static fn (Opcao $opcao): int => (int) $opcao->id,
            $opcoes->ativas($lista)
        );

        return new OpcoesDoPedido(
            $grade,
            $contabeis,
            $configuracao,
            $ids(Lista::CentrosCusto),
            $predio->centrosDeCusto(),
            $ids(Lista::ItensContabeis),
            $ids(Lista::ClassesValor),
        );
    }
}
