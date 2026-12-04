<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Tela 27: os coordenadores, agrupados pela ordem das unidades. */
final class CoordenadoresModel extends ListModel
{
    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();

        return $banco->getQuery(true)
            ->select(['c.id', 'c.nome', 'c.email', 'c.ramal', 'c.ordem', 'c.unidade_id', 'u.nome AS unidade'])
            ->from($banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES, 'c'))
            ->join('LEFT', $banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'), 'u.id = c.unidade_id')
            ->order(['u.ordem ASC', 'c.unidade_id ASC', 'c.ordem ASC', 'c.nome ASC']);
    }

    /** Todos numa página só: a lista é curta. */
    protected function populateState($ordering = null, $direction = null): void
    {
        parent::populateState($ordering, $direction);
        $this->setState('list.limit', 0);
        $this->setState('list.start', 0);
    }
}
