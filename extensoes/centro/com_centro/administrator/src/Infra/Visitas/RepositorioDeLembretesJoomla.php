<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\Lembrete;
use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\RepositorioDeLembretes;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\OrigemVisita;
use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** RN-54: o lembrete sai dos pedidos realizados da conta; dispensar grava o instante em UTC no pedido. */
final class RepositorioDeLembretesJoomla implements RepositorioDeLembretes
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function pendentesDaConta(int $contaId): array
    {
        $banco = $this->banco;
        $noticias = $banco->getQuery(true)
            ->select('1')
            ->from($banco->quoteName(RepositorioDeNoticiasEnviadasJoomla::TABELA, 'n'))
            ->where('n.visita_id = v.id');
        $consulta = $this->daConta($contaId)
            ->select(['v.id', 'v.natureza', 'v.evento_nome', 'v.fim_em'])
            ->select(OrganizacoesDaVisita::nomesEmSql($banco, 'v') . ' AS organizacoes')
            ->where('v.lembrete_dispensado_em IS NULL')
            ->where('NOT EXISTS (' . $noticias . ')')
            ->order('v.fim_em DESC');

        return array_map(static fn (object $linha): Lembrete => new Lembrete(
            (int) $linha->id,
            NaturezaPedido::from((string) $linha->natureza),
            $linha->natureza === NaturezaPedido::Evento->value
                ? (string) $linha->evento_nome : OrganizacoesDaVisita::juntar($linha->organizacoes),
            new DateTimeImmutable((string) $linha->fim_em),
        ), $banco->setQuery($consulta)->loadObjectList());
    }

    public function dispensar(int $contaId, int $visitaId, DateTimeImmutable $quando): bool
    {
        $instante = $quando->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        [$origem, $estado] = [OrigemVisita::Site->value, EstadoVisita::Realizada->value];
        $consulta = $this->banco->getQuery(true)
            ->update($this->banco->quoteName(RepositorioDeVisitasJoomla::TABELA))
            ->set('lembrete_dispensado_em = :quando')
            ->where('id = :visita AND registrado_por = :conta AND origem = :origem AND estado = :estado')
            ->where('lembrete_dispensado_em IS NULL')
            ->bind(':quando', $instante)
            ->bind(':visita', $visitaId, ParameterType::INTEGER)
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->bind(':origem', $origem)
            ->bind(':estado', $estado);
        $this->banco->setQuery($consulta)->execute();

        return $this->banco->getAffectedRows() > 0;
    }

    /** Pedidos feitos pelo site com a conta e já realizados (RN-54). */
    private function daConta(int $contaId): QueryInterface
    {
        [$origem, $estado] = [OrigemVisita::Site->value, EstadoVisita::Realizada->value];

        return $this->banco->getQuery(true)
            ->from($this->banco->quoteName(RepositorioDeVisitasJoomla::TABELA, 'v'))
            ->where('v.registrado_por = :conta AND v.origem = :origem AND v.estado = :estado')
            ->bind(':conta', $contaId, ParameterType::INTEGER)
            ->bind(':origem', $origem)
            ->bind(':estado', $estado);
    }
}
