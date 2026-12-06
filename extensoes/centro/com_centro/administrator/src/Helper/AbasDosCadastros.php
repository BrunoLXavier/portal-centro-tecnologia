<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/**
 * RF-72 (chamado 107): as telas de Cadastros, com a mesma fila de abas no topo. O menu de um componente no
 * Joomla tem um nível só; por isso o item Cadastros abre a tela com os atalhos, e cada tela leva às outras pelas abas.
 */
final class AbasDosCadastros
{
    /** @var array<string, array{string, string}> a tela, o nome da aba e a explicação do atalho */
    public const TELAS = [
        'opcoes' => ['COM_CENTRO_OPCOES', 'COM_CENTRO_CADASTROS_OPCOES_DESC'],
        'unidades' => ['COM_CENTRO_CADASTROS_UNIDADES', 'COM_CENTRO_CADASTROS_UNIDADES_DESC'],
        'coordenacoes' => ['COM_CENTRO_COORDENACOES', 'COM_CENTRO_CADASTROS_COORDENACOES_DESC'],
        'coordenadores' => ['COM_CENTRO_COORDENADORES', 'COM_CENTRO_CADASTROS_COORDENADORES_DESC'],
        'tiposadministrativos' => ['COM_CENTRO_CADASTROS_TIPOS', 'COM_CENTRO_CADASTROS_TIPOS_DESC'],
        'modelos' => ['COM_CENTRO_MODELOS', 'COM_CENTRO_CADASTROS_MODELOS_DESC'],
        'sugestoes' => ['COM_CENTRO_SUGESTOES', 'COM_CENTRO_CADASTROS_SUGESTOES_DESC'],
    ];

    /**
     * As telas que a pessoa abre (RF-15), na ordem das abas.
     *
     * @return list<string>
     */
    public static function visiveis(): array
    {
        $usuario = Factory::getApplication()->getIdentity();

        return $usuario === null ? [] : array_values(array_filter(
            array_keys(self::TELAS),
            static fn (string $tela): bool => PermissoesDasTelas::podeVer($usuario, $tela)
        ));
    }

    public static function html(string $ativa): string
    {
        $html = '<ul class="nav nav-tabs mb-3" aria-label="' . Text::_('COM_CENTRO_CADASTROS') . '">';
        foreach (self::visiveis() as $tela) {
            $atual = $tela === $ativa;
            $html .= '<li class="nav-item"><a class="nav-link' . ($atual ? ' active" aria-current="page' : '')
                . '" href="' . Route::_('index.php?option=com_centro&view=' . $tela) . '">'
                . Text::_(self::TELAS[$tela][0]) . '</a></li>';
        }

        return $html . '</ul>';
    }
}
