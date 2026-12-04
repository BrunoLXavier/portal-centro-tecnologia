<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Colunas que o tema atum_centro acrescenta à lista de artigos do painel (tela 23): a situação da foto e
 * as pautas novas, que ninguém além do autor salvou. Uma consulta por lista, não por linha.
 */
final class ListaDeArtigos
{
    /**
     * @param list<object> $itens linhas da lista nativa
     * @return array{novas: list<int>, fotos: array<int, string>} chaves de texto da coluna Foto, por artigo
     */
    public static function colunas(array $itens): array
    {
        $ids = array_map(static fn (object $item): int => (int) $item->id, $itens);
        if ($ids === []) {
            return ['novas' => [], 'fotos' => []];
        }
        $autorizacoes = self::autorizacoes($ids);
        $fotos = [];
        foreach ($itens as $item) {
            if ((string) (new Registry($item->images ?? '{}'))->get('image_intro', '') !== '') {
                $resposta = $autorizacoes[(int) $item->id] ?? '';
                $fotos[(int) $item->id] = match ($resposta) {
                    'autorizada' => 'TPL_ATUM_CENTRO_FOTO_AUTORIZADA',
                    'sem-pessoas' => 'TPL_ATUM_CENTRO_FOTO_SEM_PESSOAS',
                    default => 'TPL_ATUM_CENTRO_FOTO_SEM_RESPOSTA',
                };
            }
        }

        return ['novas' => self::novas($ids), 'fotos' => $fotos];
    }

    /**
     * @param list<int> $ids
     * @return list<int>
     */
    private static function novas(array $ids): array
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select('id')
            ->from($banco->quoteName('#__content'))
            ->whereIn('id', $ids)
            ->where('(modified_by = 0 OR modified_by = created_by)');

        return array_map('intval', $banco->setQuery($consulta)->loadColumn());
    }

    /**
     * @param list<int> $ids
     * @return array<int, string>
     */
    private static function autorizacoes(array $ids): array
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select(['v.item_id', 'v.value'])
            ->from($banco->quoteName('#__fields_values', 'v'))
            ->join('INNER', $banco->quoteName('#__fields', 'f'), 'f.id = v.field_id')
            ->where("f.context = 'com_content.article'")
            ->where("f.name = 'autorizacao-imagem'")
            ->whereIn('v.item_id', array_map('strval', $ids), \Joomla\Database\ParameterType::STRING);

        return array_map('strval', $banco->setQuery($consulta)->loadAssocList('item_id', 'value'));
    }
}
