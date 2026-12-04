<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use DateTimeImmutable;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\DetectorDeConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EscopoDoConflito;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\Visita;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Tela 9: visitas filtradas, com os conflitos de sala de cada linha (RN-16).
 *
 * @phpstan-type Filtros array{periodo: string, sala: int, estado: string, origem: string, conflito: int, busca: string}
 */
final class VisitasModel extends BaseDatabaseModel
{
    public const PERIODOS = ['semana', 'proxima', 'mes', 'todas'];

    /** @return Filtros */
    public function filtros(): array
    {
        $periodo = (string) $this->filtro('periodo', 'semana');

        return [
            'periodo' => in_array($periodo, self::PERIODOS, true) ? $periodo : 'semana',
            'sala' => (int) $this->filtro('sala', 0),
            'estado' => (string) $this->filtro('estado', ''),
            'origem' => (string) $this->filtro('origem', ''),
            'conflito' => (int) $this->filtro('conflito', 0),
            'busca' => trim((string) $this->filtro('busca', '')),
        ];
    }

    /** @return list<object> as linhas, cada uma com a lista "conflitos" das outras visitas da mesma sala e horário */
    public function linhas(): array
    {
        $filtros = $this->filtros();
        $linhas = $this->getDatabase()->setQuery($this->consultaFiltrada($filtros))->loadObjectList();
        $conflitos = $this->conflitosDasDatas(array_unique(array_column($linhas, 'data')));
        foreach ($linhas as $linha) {
            $linha->conflitos = $conflitos[(int) $linha->id] ?? [];
        }

        return array_values(array_filter(
            $linhas,
            static fn (object $linha): bool => $filtros['conflito'] === 0 || $linha->conflitos !== []
        ));
    }

    /**
     * As visitas com estes IDs, com os nomes das opções.
     *
     * @param list<int> $ids
     * @return array<int, object>
     */
    public function porIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $consulta = $this->consulta()->whereIn('v.id', $ids);

        return array_column($this->getDatabase()->setQuery($consulta)->loadObjectList(), null, 'id');
    }

    /** "10h", "11h30": o formato de horário dos mockups. */
    public static function horario(string $hora): string
    {
        [$h, $m] = array_map('intval', explode(':', $hora) + [1 => 0]);

        return $m === 0 ? "{$h}h" : sprintf('%dh%02d', $h, $m);
    }

    /**
     * @param list<string> $datas
     * @return array<int, list<object>> por ID, as visitas que conflitam com ela
     */
    private function conflitosDasDatas(array $datas): array
    {
        if ($datas === []) {
            return [];
        }
        [$de, $ate] = [min($datas), max($datas)];
        $consulta = $this->consulta()
            ->where('DATE(v.inicio_em) <= :ate AND DATE(v.fim_em) >= :de')
            ->bind(':de', $de)
            ->bind(':ate', $ate);
        $doDia = $this->getDatabase()->setQuery($consulta)->loadObjectList();
        $porId = array_column($doDia, null, 'id');
        $visitas = array_map(RepositorioDeVisitasJoomla::paraVisita(...), $doDia);
        $detector = new DetectorDeConflito();
        $conflitos = [];
        foreach ($visitas as $visita) {
            $outras = $detector->conflitos($visita, $visitas, EscopoDoConflito::SolicitadasEAprovadas);
            $conflitos[(int) $visita->id] = array_map(static fn (Visita $outra): object => $porId[$outra->id], $outras);
        }

        return $conflitos;
    }

    /** @param Filtros $filtros */
    private function consultaFiltrada(array $filtros): QueryInterface
    {
        $consulta = $this->consulta()->order(['v.inicio_em', 'v.id']);
        $periodo = $this->periodo($filtros['periodo']);
        if ($periodo !== null) {
            [$de, $ate] = $periodo;
            $consulta->where('DATE(v.inicio_em) <= :ate AND DATE(v.fim_em) >= :de')
                ->bind(':de', $de)
                ->bind(':ate', $ate);
        }
        if ($filtros['sala'] > 0) {
            $consulta->where('v.sala_id = :sala')->bind(':sala', $filtros['sala'], ParameterType::INTEGER);
        }
        if ($filtros['estado'] !== '') {
            $consulta->where('v.estado = :estado')->bind(':estado', $filtros['estado']);
        }
        if ($filtros['origem'] !== '') {
            $consulta->where('v.origem = :origem')->bind(':origem', $filtros['origem']);
        }
        if ($filtros['busca'] !== '') {
            $busca = '%' . $filtros['busca'] . '%';
            $nomes = OrganizacoesDaVisita::nomesEmSql($this->getDatabase(), 'v');
            $consulta->where('(' . $nomes . ' LIKE :busca OR v.demandante LIKE :busca2)')
                ->bind(':busca', $busca)->bind(':busca2', $busca);
        }

        return $consulta;
    }

    /** @return ?array{string, string} primeiro e último dia, pelo relógio do prédio */
    private function periodo(string $periodo): ?array
    {
        $hoje = CentroComponent::instancia()->relogio()->agora();
        $segunda = $hoje->modify('monday this week');

        return match ($periodo) {
            'semana' => self::dias($segunda, $segunda->modify('+6 days')),
            'proxima' => self::dias($segunda->modify('+7 days'), $segunda->modify('+13 days')),
            'mes' => self::dias($hoje->modify('first day of this month'), $hoje->modify('last day of this month')),
            default => null,
        };
    }

    /** @return array{string, string} */
    private static function dias(DateTimeImmutable $de, DateTimeImmutable $ate): array
    {
        return [$de->format('Y-m-d'), $ate->format('Y-m-d')];
    }

    private function consulta(): QueryInterface
    {
        $banco = $this->getDatabase();

        return $banco->getQuery(true)
            ->select('v.*')
            // Data e horas separadas para as telas, que ainda mostram pedidos de um dia (tarefa 5 da fase 1).
            ->select("DATE(v.inicio_em) AS data, TIME_FORMAT(v.inicio_em, '%H:%i') AS inicio")
            ->select("TIME_FORMAT(v.fim_em, '%H:%i') AS fim")
            ->select(OrganizacoesDaVisita::nomesEmSql($banco, 'v') . ' AS organizacao')
            ->select(['s.nome AS sala', 's.complemento AS andar', 'c.nome AS cargo'])
            ->from($banco->quoteName(RepositorioDeVisitasJoomla::TABELA, 'v'))
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 's'), 's.id = v.sala_id')
            ->join('LEFT', $banco->quoteName('#__centro_opcoes', 'c'), 'c.id = v.cargo_id');
    }

    private function filtro(string $nome, mixed $padrao): mixed
    {
        $aplicacao = Factory::getApplication();

        return $aplicacao instanceof CMSApplication
            ? $aplicacao->getUserStateFromRequest("com_centro.visitas.{$nome}", $nome, $padrao)
            : $padrao;
    }
}
