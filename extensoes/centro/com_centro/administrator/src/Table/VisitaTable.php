<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Table;

use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Só para ler o registro no formulário e excluir pela lista; gravar passa pelo caso de uso RegistrarVisita. */
final class VisitaTable extends Table
{
    public function __construct(DatabaseInterface $db)
    {
        parent::__construct('#__centro_visitas', 'id', $db);
    }
}
