<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/**
 * RN-168: Voltar à lista, Anterior e Próximo na ficha, na ordem e com os filtros da lista. A lista guarda na sessão o
 * endereço com os filtros e os pedidos da página mostrada; a ficha os lê.
 */
final class NavegacaoDaFicha
{
    /** @param list<object> $itens os pedidos da página da lista, na ordem mostrada */
    public static function guardar(string $lista, array $itens): void
    {
        $aplicacao = Factory::getApplication();
        if (!$aplicacao instanceof CMSApplication) {
            return;
        }
        $aplicacao->setUserState("com_centro.{$lista}.ficha", [
            'volta' => Uri::getInstance()->toString(['path', 'query']),
            'ids' => array_map(static fn (object $item): int => (int) $item->id, $itens),
        ]);
    }

    /** A barra da ficha: Voltar à lista (com os filtros), Anterior e Próximo, quando o pedido está na lista guardada. */
    public static function barra(string $lista, string $ficha, int $id): void
    {
        $aplicacao = Factory::getApplication();
        $guardada = $aplicacao instanceof CMSApplication
            ? (array) $aplicacao->getUserState("com_centro.{$lista}.ficha", [])
            : [];
        $volta = (string) ($guardada['volta'] ?? Route::_('index.php?option=com_centro&view=' . $lista));
        ToolbarHelper::link($volta, 'COM_CENTRO_VOLTAR_A_LISTA', 'arrow-left');
        $ids = array_values((array) ($guardada['ids'] ?? []));
        $posicao = array_search($id, $ids, true);
        if ($posicao === false) {
            return;
        }
        $endereco = static fn (int $outro): string
            => Route::_('index.php?option=com_centro&view=' . $ficha . '&id=' . $outro);
        if ($posicao > 0) {
            ToolbarHelper::link($endereco((int) $ids[$posicao - 1]), 'COM_CENTRO_ANTERIOR', 'chevron-left');
        }
        if ($posicao < \count($ids) - 1) {
            ToolbarHelper::link($endereco((int) $ids[$posicao + 1]), 'COM_CENTRO_PROXIMO', 'chevron-right');
        }
    }
}
