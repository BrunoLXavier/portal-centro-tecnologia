<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Tela 27: os gestores, agrupados pela ordem das unidades, com as coordenações de cada um, só para ler (RF-68). */
final class CoordenadoresModel extends ListModel
{
    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();

        return $banco->getQuery(true)
            ->select(['c.id', 'c.nome', 'c.email', 'c.ramal', 'c.destaque', 'c.cargo', 'c.ordem', 'c.unidade_id'])
            ->select('u.nome AS unidade')
            ->select('(' . $this->coordenacoes() . ') AS coordenacoes')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES, 'c'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = c.unidade_id')
            ->order(['u.ordem ASC', 'c.unidade_id ASC', 'c.ordem ASC', 'c.nome ASC']);
    }

    /** RF-68: os nomes das coordenações do gestor, na ordem da tela de coordenações, numa coluna. */
    private function coordenacoes(): string
    {
        $banco = $this->getDatabase();

        return (string) $banco->getQuery(true)
            ->select("GROUP_CONCAT(k.nome ORDER BY k.ordem, k.nome SEPARATOR ', ')")
            ->from($banco->quoteName(RepositorioDoPredioJoomla::GESTORES_DAS_COORDENACOES, 'g'))
            ->join('INNER', $banco->quoteName(RepositorioDoPredioJoomla::COORDENACOES, 'k'), 'k.id = g.coordenacao_id')
            ->where('g.coordenador_id = c.id');
    }

    /** Todos numa página só: a lista é curta. */
    protected function populateState($ordering = null, $direction = null): void
    {
        parent::populateState($ordering, $direction);
        $this->setState('list.limit', 0);
        $this->setState('list.start', 0);
    }
}
