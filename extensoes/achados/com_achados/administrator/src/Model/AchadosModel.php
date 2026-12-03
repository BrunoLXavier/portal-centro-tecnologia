<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Model;

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/**
 * Tela 16: todos os chamados, com filtros por estado, tipo de marcação, autor, período e busca (RF-ACH-03).
 *
 * @phpstan-type Filtros array{estado: string, tipo: string, autor: int, periodo: int, busca: string}
 */
final class AchadosModel extends BaseDatabaseModel
{
    public const NAO_ENCERRADOS = 'abertos';
    public const PERIODOS = [7, 30, 90, 0];

    /** @return Filtros */
    public function filtros(): array
    {
        $periodo = (int) $this->filtro('periodo', 30);

        return [
            'estado' => (string) $this->filtro('estado', self::NAO_ENCERRADOS),
            'tipo' => (string) $this->filtro('tipo', ''),
            'autor' => (int) $this->filtro('autor', 0),
            'periodo' => in_array($periodo, self::PERIODOS, true) ? $periodo : 30,
            'busca' => trim((string) $this->filtro('busca', '')),
        ];
    }

    /** @return list<object> com "marcacoes" (tipo => quantidade) */
    public function linhas(): array
    {
        $linhas = $this->getDatabase()->setQuery($this->consulta($this->filtros()))->loadObjectList();
        $marcacoes = $this->contagemDeMarcacoes(array_map('intval', array_column($linhas, 'id')));
        foreach ($linhas as $linha) {
            $linha->marcacoes = $marcacoes[(int) $linha->id] ?? [];
        }

        return array_values($linhas);
    }

    /** @return array<int, string> quem já registrou achado, para o filtro de autor */
    public function autores(): array
    {
        $consulta = $this->getDatabase()->getQuery(true)
            ->select(['DISTINCT u.id', 'u.name'])
            ->from($this->getDatabase()->quoteName('#__achados', 'a'))
            ->join('INNER', $this->getDatabase()->quoteName('#__users', 'u'), 'u.id = a.autor_id')
            ->order('u.name');

        return array_map('strval', $this->getDatabase()->setQuery($consulta)->loadAssocList('id', 'name'));
    }

    /** @param Filtros $filtros */
    private function consulta(array $filtros): QueryInterface
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['a.id', 'a.autor_id', 'a.endereco', 'a.titulo_tela', 'a.estado'])
            ->select(['a.criado_em', 'a.atualizado_em'])
            ->select('u.name AS autor_nome')
            ->from($banco->quoteName('#__achados', 'a'))
            ->join('LEFT', $banco->quoteName('#__users', 'u'), 'u.id = a.autor_id')
            ->order('a.criado_em DESC');
        $this->filtrarEstado($consulta, $filtros['estado']);
        if ($filtros['tipo'] !== '') {
            $tipo = $filtros['tipo'];
            $consulta->where('EXISTS (SELECT 1 FROM ' . $banco->quoteName('#__achados_marcacoes')
                . ' m WHERE m.achado_id = a.id AND m.tipo = :tipo)')->bind(':tipo', $tipo);
        }
        if ($filtros['autor'] > 0) {
            $consulta->where('a.autor_id = :autor')->bind(':autor', $filtros['autor'], ParameterType::INTEGER);
        }
        if ($filtros['periodo'] > 0) {
            $desde = Factory::getDate('-' . $filtros['periodo'] . ' days')->toSql();
            $consulta->where('a.criado_em >= :desde')->bind(':desde', $desde);
        }
        if ($filtros['busca'] !== '') {
            $busca = '%' . $filtros['busca'] . '%';
            $naMarcacao = 'EXISTS (SELECT 1 FROM ' . $banco->quoteName('#__achados_marcacoes')
                . ' m2 WHERE m2.achado_id = a.id AND m2.comentario LIKE :b4)';
            $noChamado = 'a.titulo_tela LIKE :b1 OR a.endereco LIKE :b2 OR a.descricao LIKE :b3';
            $consulta->where('(' . $noChamado . ' OR ' . $naMarcacao . ')')
                ->bind([':b1', ':b2', ':b3', ':b4'], $busca);
        }

        return $consulta;
    }

    private function filtrarEstado(QueryInterface $consulta, string $estado): void
    {
        if ($estado === self::NAO_ENCERRADOS) {
            $encerrados = [EstadoAchado::Recusado->value, EstadoAchado::Implantado->value];
            $consulta->whereNotIn('a.estado', $encerrados, ParameterType::STRING);
        } elseif (EstadoAchado::tryFrom($estado) !== null) {
            $consulta->where('a.estado = :estado')->bind(':estado', $estado);
        }
    }

    /**
     * @param list<int> $ids
     * @return array<int, array<string, int>>
     */
    private function contagemDeMarcacoes(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $consulta = $this->getDatabase()->getQuery(true)
            ->select(['achado_id', 'tipo', 'COUNT(*) AS quantas'])
            ->from($this->getDatabase()->quoteName('#__achados_marcacoes'))
            ->whereIn('achado_id', $ids)
            ->where("tipo <> 'tarja'")
            ->group(['achado_id', 'tipo']);
        $contagem = [];
        foreach ($this->getDatabase()->setQuery($consulta)->loadObjectList() as $linha) {
            $contagem[(int) $linha->achado_id][(string) $linha->tipo] = (int) $linha->quantas;
        }

        return $contagem;
    }

    private function filtro(string $nome, mixed $padrao): mixed
    {
        $aplicacao = Factory::getApplication();

        return $aplicacao instanceof CMSApplication
            ? $aplicacao->getUserStateFromRequest("com_achados.achados.{$nome}", $nome, $padrao)
            : $padrao;
    }
}
