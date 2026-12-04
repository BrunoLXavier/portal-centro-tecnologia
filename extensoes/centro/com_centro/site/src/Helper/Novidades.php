<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

/**
 * Seções com novidade (RN-46, achado 77, resposta 3B): algo dos últimos 7 dias, igual para todos. O losango do
 * título fica laranja e pulsa ao abrir a página.
 */
final class Novidades
{
    private const DIAS = 7;

    /** Agenda: visita aprovada ou realizada que entrou nos últimos 7 dias (a visita não guarda a data da aprovação). */
    public static function naAgenda(): bool
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $desde = self::desde();
        $consulta = $banco->getQuery(true)
            ->select('1')
            ->from($banco->quoteName(RepositorioDeVisitasJoomla::TABELA))
            ->whereIn('estado', [EstadoVisita::Aprovada->value, EstadoVisita::Realizada->value], ParameterType::STRING)
            ->where('criada_em >= :desde')
            ->bind(':desde', $desde)
            ->setLimit(1);

        return (bool) $banco->setQuery($consulta)->loadResult();
    }

    /** Notícias: notícia publicada nos últimos 7 dias. */
    public static function nasNoticias(): bool
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $desde = self::desde();
        $agora = Factory::getDate()->toSql();
        $consulta = $banco->getQuery(true)
            ->select('1')
            ->from($banco->quoteName('#__content', 'c'))
            ->join('INNER', $banco->quoteName('#__categories', 'k'), 'k.id = c.catid')
            ->where("k.path LIKE 'noticias/%'")
            ->where('c.state = 1')
            ->where('c.publish_up >= :desde')
            ->where('c.publish_up <= :agora')
            ->bind(':desde', $desde)
            ->bind(':agora', $agora)
            ->setLimit(1);

        return (bool) $banco->setQuery($consulta)->loadResult();
    }

    /** Em UTC, como o banco grava criada_em e publish_up. */
    private static function desde(): string
    {
        return Factory::getDate('-' . self::DIAS . ' days')->toSql();
    }
}
