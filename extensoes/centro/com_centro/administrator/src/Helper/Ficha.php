<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** Ficha de pedido em duas colunas (RN-168): grupos de dados, decisão parada e linha do tempo. */
final class Ficha
{
    /**
     * @param list<array{string, list<array{string, string}>}> $grupos título e linhas de cada grupo
     * @param list<array{string, string}> $tempo
     */
    public static function desenhar(array $grupos, string $decisao, array $tempo): string
    {
        return LayoutHelper::render('centro.ficha', [
            'grupos' => $grupos,
            'decisao' => $decisao,
            'tempo' => $tempo,
        ], self::layouts());
    }

    /**
     * A mudança de estado: o estado e o texto que quem pediu lê. Na manutenção e no acesso, o campo "motivo"; no
     * administrativo, "texto", com o rótulo e a dica dele.
     *
     * @param array<string, string> $estados valor e nome de cada estado
     * @param array{campo?: string, valor?: string, rotulo?: string, dica?: string, limite?: int} $texto
     */
    public static function mudarEstado(string $tarefa, array $estados, object $item, array $texto = []): string
    {
        return LayoutHelper::render('centro.mudar-estado', [
            'acao' => Route::_('index.php?option=com_centro&id=' . (int) $item->id),
            'tarefa' => $tarefa,
            'estados' => $estados,
            'atual' => (string) $item->estado,
            'campo' => $texto['campo'] ?? 'motivo',
            'motivo' => $texto['valor'] ?? (string) ($item->motivo ?? ''),
            'rotulo' => $texto['rotulo'] ?? 'COM_CENTRO_MANUTENCAO_MOTIVO',
            'dica' => $texto['dica'] ?? 'COM_CENTRO_MANUTENCAO_MOTIVO_DICA',
            'limite' => $texto['limite'] ?? 1000,
        ], self::layouts());
    }

    /**
     * Os momentos que o registro guarda: chegou, aberto pela administração e o último estado, com o nome dele, mais
     * os outros que a ficha tiver (as correções do administrativo), em ordem.
     *
     * @param list<array{string, string}> $outros instante em UTC e o que houve, em HTML
     * @return list<array{string, string}>
     */
    public static function tempo(object $item, string $nomeDoEstado, array $outros = []): array
    {
        $momentos = [[(string) $item->criado_em, Text::_('COM_CENTRO_TEMPO_CHEGOU')]];
        if (!empty($item->aberto_em)) {
            $momentos[] = [(string) $item->aberto_em, Text::_('COM_CENTRO_TEMPO_ABERTO')];
        }
        if (!empty($item->estado_em)) {
            $estado = Text::sprintf('COM_CENTRO_TEMPO_ESTADO', $nomeDoEstado);
            $momentos[] = [(string) $item->estado_em, htmlspecialchars($estado, ENT_QUOTES, 'UTF-8')];
        }
        $momentos = [...$momentos, ...$outros];
        usort($momentos, static fn (array $a, array $b): int => strcmp($a[0], $b[0]));

        return array_map(
            static fn (array $momento): array => [NoticiaenviadaModel::quando($momento[0]), $momento[1]],
            $momentos
        );
    }

    private static function layouts(): string
    {
        return JPATH_ADMINISTRATOR . '/components/com_centro/layouts';
    }
}
