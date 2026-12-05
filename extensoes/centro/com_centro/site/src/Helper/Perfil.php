<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Pedidos\Solicitante;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Os campos "Cargo" (tela 29), "Unidade" (RN-95, achado 90) e "Telefone" (RN-131) do perfil, que os formulários
 * do site trazem preenchidos (RN-22, RN-37, RN-55).
 */
final class Perfil
{
    /** O ID da opção da lista Cargos gravada no perfil, ou nulo. */
    public static function cargo(int $usuarioId): ?string
    {
        return self::valor($usuarioId, 'cargo');
    }

    /**
     * A unidade do perfil nos nomes do bloco Solicitante: o ID, ou "Outra" com o texto. Vazio quando não há.
     *
     * @return array<string, string>
     */
    public static function unidade(int $usuarioId): array
    {
        $unidade = (string) self::valor($usuarioId, 'unidade');
        if ($unidade === Solicitante::OUTRA) {
            return ['unidade_id' => $unidade, 'unidade_nome' => (string) self::valor($usuarioId, 'unidade-outra')];
        }

        return (int) $unidade > 0 ? ['unidade_id' => $unidade] : [];
    }

    /**
     * RN-131: o telefone do perfil no nome do bloco Solicitante; vazio quando não há.
     *
     * @return array<string, string>
     */
    public static function telefone(int $usuarioId): array
    {
        $telefone = trim((string) self::valor($usuarioId, 'telefone'));

        return $telefone === '' ? [] : ['telefone' => $telefone];
    }

    private static function valor(int $usuarioId, string $campo): ?string
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select('v.value')
            ->from($banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.context = 'com_users.user'")
            ->where('f.name = :campo')
            ->where('v.item_id = :usuario')
            ->bind(':campo', $campo)
            ->bind(':usuario', $usuarioId, ParameterType::INTEGER);
        $valor = $banco->setQuery($consulta)->loadResult();

        return $valor === null ? null : (string) $valor;
    }
}
