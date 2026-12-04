<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/** O campo "Cargo" do perfil (tela 29), que os formulários do site trazem preenchido (RN-22, RN-37). */
final class Perfil
{
    /** O ID da opção da lista Cargos gravada no perfil, ou nulo. */
    public static function cargo(int $usuarioId): ?string
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select('v.value')
            ->from($banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.context = 'com_users.user'")
            ->where("f.name = 'cargo'")
            ->where('v.item_id = :usuario')
            ->bind(':usuario', $usuarioId, ParameterType::INTEGER);
        $valor = $banco->setQuery($consulta)->loadResult();

        return $valor === null ? null : (string) $valor;
    }
}
