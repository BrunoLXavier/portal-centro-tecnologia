<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Painel;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\CompromissoDoDia;
use Firjan\Component\Centro\Administrator\Aplicacao\Painel\RepositorioDoDia;
use Firjan\Component\Centro\Administrator\Infra\Visitas\DiasDaVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Visitas e avulsos de um dia; inicio_em, fim_em e avulso_em no relógio de parede do prédio (AGENTS.md, seção 15). */
final class RepositorioDoDiaJoomla implements RepositorioDoDia
{
    public function __construct(private readonly DatabaseInterface $banco)
    {
    }

    public function visitas(DateTimeImmutable $dia): array
    {
        [$inicio, $fim] = self::limites($dia);
        $consulta = $this->banco->getQuery(true)
            // RN-200: o começo do dia da visita que cai neste dia; as noites entre os dias ficam livres.
            ->select(DiasDaVisita::inicioNoPeriodoEmSql($this->banco, 'v', ':inicio2', ':fim2') . ' AS inicio_em')
            ->select(['v.natureza', 'v.evento_nome', 'v.demandante', 'v.estado', 's.nome AS sala'])
            ->select(OrganizacoesDaVisita::nomesEmSql($this->banco, 'v') . ' AS organizacoes')
            ->select('(SELECT COUNT(*) FROM #__centro_visitantes t WHERE t.visita_id = v.id) AS visitantes')
            ->from($this->banco->quoteName('#__centro_visitas', 'v'))
            ->join('LEFT', $this->banco->quoteName('#__centro_opcoes', 's'), 's.id = v.sala_id')
            ->where('v.estado IN (' . $this->banco->quote('aprovada') . ', ' . $this->banco->quote('solicitada') . ')')
            ->where(DiasDaVisita::tocaEmSql($this->banco, 'v', ':inicio', ':fim'))
            ->bind(':fim', $fim)
            ->bind(':inicio', $inicio)
            ->bind(':fim2', $fim)
            ->bind(':inicio2', $inicio);
        $compromissos = [];
        foreach ($this->banco->setQuery($consulta)->loadObjectList() as $linha) {
            $comeco = new DateTimeImmutable((string) $linha->inicio_em);
            $titulo = $linha->natureza === 'evento' && (string) $linha->evento_nome !== ''
                ? (string) $linha->evento_nome
                : OrganizacoesDaVisita::juntar($linha->organizacoes);
            $compromissos[] = new CompromissoDoDia(
                max($comeco, new DateTimeImmutable($inicio)),
                $titulo !== '' ? $titulo : (string) $linha->demandante,
                (string) $linha->sala,
                (string) $linha->estado,
                (int) $linha->visitantes,
                (string) $linha->demandante,
                $comeco < new DateTimeImmutable($inicio)
            );
        }

        return $compromissos;
    }

    public function avulsos(DateTimeImmutable $dia): array
    {
        [$inicio, $fim] = self::limites($dia);
        $consulta = $this->banco->getQuery(true)
            ->select(['avulso_em', 'nome', 'empresa', 'avulso_ponto_focal'])
            ->from($this->banco->quoteName('#__centro_visitantes'))
            ->where('visita_id IS NULL AND avulso_em >= :inicio AND avulso_em < :fim')
            ->bind(':inicio', $inicio)
            ->bind(':fim', $fim);

        return array_map(
            static fn (object $linha): CompromissoDoDia => new CompromissoDoDia(
                new DateTimeImmutable((string) $linha->avulso_em),
                trim((string) $linha->nome . ((string) $linha->empresa !== '' ? ', ' . $linha->empresa : '')),
                '',
                null,
                1,
                (string) $linha->avulso_ponto_focal
            ),
            $this->banco->setQuery($consulta)->loadObjectList()
        );
    }

    /** @return array{string, string} */
    private static function limites(DateTimeImmutable $dia): array
    {
        return [$dia->format('Y-m-d 00:00:00'), $dia->modify('+1 day')->format('Y-m-d 00:00:00')];
    }
}
