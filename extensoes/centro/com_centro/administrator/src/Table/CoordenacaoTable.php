<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Coordenações (RN-140): gravar, excluir e ordenar pelos recursos nativos do Joomla. */
final class CoordenacaoTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__centro_coordenacoes', 'id', $db);
        $this->setColumnAlias('ordering', 'ordem');
    }

    public function check(): bool
    {
        if ((int) $this->get('unidade_id') === 0) {
            $this->set('unidade_id', null);
        }

        return parent::check();
    }

    /** A unidade tirada na edição grava NULL, e não fica a de antes (RN-140). */
    public function store($updateNulls = true): bool
    {
        return parent::store(true);
    }
}
