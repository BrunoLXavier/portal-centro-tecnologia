<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Infra\Visitas;

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** Escolhas múltiplas do pedido (RN-26, RN-27): laboratórios, públicos e necessidades do evento. */
final class EscolhasDaVisita
{
    public const TABELA = '#__centro_visitas_escolhas';

    private const SEPARADOR = "\n";

    /** Subconsulta com os nomes das opções escolhidas na lista, em ordem de lista, para o pedido com o apelido dado. */
    public static function nomesEmSql(DatabaseInterface $banco, string $visita, Lista $lista): string
    {
        return '(SELECT GROUP_CONCAT(eo.nome ORDER BY eo.ordem, eo.nome SEPARATOR '
            . $banco->quote(self::SEPARADOR) . ') FROM ' . $banco->quoteName(self::TABELA, 've')
            . ' INNER JOIN ' . $banco->quoteName('#__centro_opcoes', 'eo') . ' ON eo.id = ve.opcao_id'
            . ' WHERE ve.visita_id = ' . $visita . '.id AND ve.lista = ' . $banco->quote($lista->value) . ')';
    }

    /** @return list<string> */
    public static function separar(?string $nomes): array
    {
        return array_values(array_filter(
            explode(self::SEPARADOR, (string) $nomes),
            static fn (string $nome): bool => $nome !== ''
        ));
    }
}
