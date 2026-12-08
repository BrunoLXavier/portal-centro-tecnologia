<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Extension;

use Firjan\Component\Centro\Administrator\Aplicacao\Listas\RespostasOutro;
use Firjan\Component\Centro\Administrator\Infra\Listas\RespostasOutroJoomla;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** RN-179, RF-78: os textos do "Outro" dos pedidos, para os casos de uso de cada formulário e as fichas do painel. */
final class ComposicaoDosOutros
{
    public static function respostas(): RespostasOutro
    {
        return new RespostasOutroJoomla(Factory::getContainer()->get(DatabaseInterface::class));
    }
}
