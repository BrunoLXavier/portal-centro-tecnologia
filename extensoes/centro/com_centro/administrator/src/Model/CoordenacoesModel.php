<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** RF-70: as coordenações, pela ordem das unidades (as sem unidade no fim), com gestores e centros de custo. */
final class CoordenacoesModel extends ListModel
{
    /** @return array{busca: string, unidade: int} */
    public function filtros(): array
    {
        return [
            'busca' => (string) $this->getState('filtro.busca'),
            'unidade' => (int) $this->getState('filtro.unidade'),
        ];
    }

    /** @return list<object> id e nome das unidades, para o filtro */
    public function unidades(): array
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['id', 'nome'])
            ->from($banco->quoteName(RepositorioDoPredioJoomla::UNIDADES))
            ->order(['ordem ASC', 'id ASC']);

        return array_values($banco->setQuery($consulta)->loadObjectList());
    }

    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();
        $consulta = $banco->getQuery(true)
            ->select(['k.id', 'k.nome', 'k.unidade_id', 'u.nome AS unidade'])
            ->select('(' . $this->gestores() . ') AS gestores')
            ->select('(' . $this->centrosDeCusto() . ') AS centros_custo')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENACOES, 'k'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = k.unidade_id')
            ->order(['u.id IS NULL ASC', 'u.ordem ASC', 'k.unidade_id ASC', 'k.ordem ASC', 'k.nome ASC']);
        $filtros = $this->filtros();
        if ($filtros['busca'] !== '') {
            $busca = '%' . $filtros['busca'] . '%';
            $consulta->where('k.nome LIKE :busca')->bind(':busca', $busca);
        }
        if ($filtros['unidade'] > 0) {
            $unidade = $filtros['unidade'];
            $consulta->where('k.unidade_id = :unidade')->bind(':unidade', $unidade, ParameterType::INTEGER);
        }

        return $consulta;
    }

    /** Todos numa página só: a lista é curta. */
    protected function populateState($ordering = null, $direction = null): void
    {
        parent::populateState($ordering, $direction);
        $aplicacao = Factory::getApplication();
        if ($aplicacao instanceof CMSApplication) {
            $busca = $aplicacao->getUserStateFromRequest('com_centro.coordenacoes.busca', 'busca', '');
            $unidade = $aplicacao->getUserStateFromRequest('com_centro.coordenacoes.unidade', 'unidade', '0', 'int');
            $this->setState('filtro.busca', trim((string) $busca));
            $this->setState('filtro.unidade', (int) $unidade);
        }
        $this->setState('list.limit', 0);
        $this->setState('list.start', 0);
    }

    /** Os nomes dos gestores da coordenação numa coluna. */
    private function gestores(): string
    {
        $banco = $this->getDatabase();

        return (string) $banco->getQuery(true)
            ->select("GROUP_CONCAT(d.nome ORDER BY d.ordem, d.nome SEPARATOR ', ')")
            ->from($banco->quoteName(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES, 'g'))
            ->join('INNER', $banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES, 'd'), 'd.id = g.coordenador_id')
            ->where('g.coordenacao_id = k.id');
    }

    /** RN-135: os nomes dos centros de custo da coordenação, na ordem da lista, numa coluna. */
    private function centrosDeCusto(): string
    {
        $banco = $this->getDatabase();

        return (string) $banco->getQuery(true)
            ->select("GROUP_CONCAT(o.nome ORDER BY o.ordem, o.nome SEPARATOR ', ')")
            ->from($banco->quoteName(RepositorioDoPredioJoomla::LIGACOES, 'l'))
            ->join('INNER', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = l.opcao_id')
            ->where('l.coordenacao_id = k.id');
    }
}
