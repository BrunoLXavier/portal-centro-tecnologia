<?php

/** Exibe o nome da coordenação gravada no campo coordenacaodopredio do perfil (RN-144). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** @var \stdClass $field */

$predio = new RepositorioDoPredioJoomla(Factory::getContainer()->get(DatabaseInterface::class));
foreach ($predio->coordenacoesPorUnidade() as $coordenacoes) {
    if (isset($coordenacoes[(int) $field->value])) {
        echo htmlspecialchars($coordenacoes[(int) $field->value], ENT_QUOTES, 'UTF-8');
    }
}
