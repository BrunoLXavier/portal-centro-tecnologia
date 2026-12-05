<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Tela 27: os coordenadores, agrupados pela ordem das unidades, com a coordenação e os centros de custo (RF-68). */
final class CoordenadoresModel extends ListModel
{
    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();

        return $banco->getQuery(true)
            ->select(['c.id', 'c.nome', 'c.email', 'c.ramal', 'c.ordem', 'c.unidade_id', 'u.nome AS unidade'])
            ->select(['c.coordenacao', '(' . $this->centrosDeCusto() . ') AS centros_custo'])
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES, 'c'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = c.unidade_id')
            ->order(['u.ordem ASC', 'c.unidade_id ASC', 'c.ordem ASC', 'c.nome ASC']);
    }

    /** RF-68: os nomes dos centros de custo do gestor, na ordem da lista, numa coluna. */
    private function centrosDeCusto(): string
    {
        $banco = $this->getDatabase();

        return (string) $banco->getQuery(true)
            ->select("GROUP_CONCAT(o.nome ORDER BY o.ordem, o.nome SEPARATOR ', ')")
            ->from($banco->quoteName(RepositorioDoPredioJoomla::LIGACOES, 'l'))
            ->join('INNER', $banco->quoteName('#__centro_opcoes', 'o'), 'o.id = l.opcao_id')
            ->where('l.coordenador_id = c.id');
    }

    /** Todos numa página só: a lista é curta. */
    protected function populateState($ordering = null, $direction = null): void
    {
        parent::populateState($ordering, $direction);
        $this->setState('list.limit', 0);
        $this->setState('list.start', 0);
    }
}
