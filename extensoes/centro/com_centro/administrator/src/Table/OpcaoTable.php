<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Só para os recursos nativos da lista: ativar, desativar e ordenar por arrastar. */
final class OpcaoTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__centro_opcoes', 'id', $db);
        $this->setColumnAlias('published', 'ativa');
        $this->setColumnAlias('ordering', 'ordem');
    }
}
