<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Model;

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\Database\QueryInterface;

\defined('_JEXEC') or die;

/** Tela 27: as unidades do prédio na ordem da página inicial, com quantos coordenadores cada uma tem. */
final class UnidadesModel extends ListModel
{
    protected function getListQuery(): QueryInterface
    {
        $banco = $this->getDatabase();

        return $banco->getQuery(true)
            ->select(['u.id', 'u.nome', 'u.tipo', 'u.competencias', 'u.ordem', 'u.publicada'])
            ->select('(SELECT COUNT(*) FROM ' . $banco->quoteName(RepositorioDoPredioJoomla::COORDENADORES)
                . ' AS c WHERE c.unidade_id = u.id) AS coordenadores')
            ->from($banco->quoteName(RepositorioDoPredioJoomla::UNIDADES, 'u'))
            ->order(['u.ordem ASC', 'u.id ASC']);
    }

    /** Todas numa página só: a lista é curta e a ordem se ajusta arrastando. */
    protected function populateState($ordering = null, $direction = null): void
    {
        parent::populateState($ordering, $direction);
        $this->setState('list.limit', 0);
        $this->setState('list.start', 0);
    }
}
