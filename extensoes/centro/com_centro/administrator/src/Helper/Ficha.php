<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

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
     * A mudança de estado da manutenção e do acesso.
     *
     * @param array<string, string> $estados valor e nome de cada estado
     */
    public static function mudarEstado(string $acao, string $tarefa, array $estados, object $item): string
    {
        return LayoutHelper::render('centro.mudar-estado', [
            'acao' => $acao,
            'tarefa' => $tarefa,
            'estados' => $estados,
            'atual' => (string) $item->estado,
            'motivo' => (string) ($item->motivo ?? ''),
        ], self::layouts());
    }

    /**
     * Os momentos que o registro guarda: chegou, aberto pela administração e o último estado, com o nome dele.
     *
     * @return list<array{string, string}>
     */
    public static function tempo(object $item, string $nomeDoEstado): array
    {
        $tempo = [[NoticiaenviadaModel::quando((string) $item->criado_em), Text::_('COM_CENTRO_TEMPO_CHEGOU')]];
        if (!empty($item->aberto_em)) {
            $tempo[] = [NoticiaenviadaModel::quando((string) $item->aberto_em), Text::_('COM_CENTRO_TEMPO_ABERTO')];
        }
        if (!empty($item->estado_em)) {
            $tempo[] = [
                NoticiaenviadaModel::quando((string) $item->estado_em),
                htmlspecialchars(Text::sprintf('COM_CENTRO_TEMPO_ESTADO', $nomeDoEstado), ENT_QUOTES, 'UTF-8'),
            ];
        }

        return $tempo;
    }

    private static function layouts(): string
    {
        return JPATH_ADMINISTRATOR . '/components/com_centro/layouts';
    }
}
