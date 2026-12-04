<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Quem está no prédio (RN-42): gravar, excluir e ordenar pelos recursos nativos do Joomla. */
final class CoordenadorTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__centro_coordenadores', 'id', $db);
        $this->setColumnAlias('ordering', 'ordem');
    }
}
