<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\User\User;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * RN-162 (chamado 117): o superusuário vê um menu por vez no painel, o do Centro ou o do Joomla, e troca pelo botão
 * "Centro | Joomla" no alto do menu. A escolha fica no perfil dele; sem escolha, vale o do Joomla. Os outros grupos
 * só têm o menu do Centro.
 */
final class MenuDoSuperusuario
{
    public const CENTRO = 'centro';
    public const JOOMLA = 'joomla';
    private const PARAMETRO = 'centro_menu';

    public static function eSuperusuario(User $usuario): bool
    {
        return !$usuario->guest && $usuario->authorise('core.admin');
    }

    public static function escolha(User $usuario): string
    {
        return $usuario->getParam(self::PARAMETRO, self::JOOMLA) === self::CENTRO ? self::CENTRO : self::JOOMLA;
    }

    public static function guardar(User $usuario, string $menu): bool
    {
        $usuario->setParam(self::PARAMETRO, $menu === self::CENTRO ? self::CENTRO : self::JOOMLA);

        return $usuario->save(true);
    }

    /** O menu que um módulo de menu do painel mostra; null para os outros módulos. */
    public static function menuDoModulo(object $modulo): ?string
    {
        if (($modulo->module ?? '') !== 'mod_menu' || ($modulo->position ?? '') !== 'menu') {
            return null;
        }
        $tipo = (string) (new Registry($modulo->params ?? ''))->get('menutype', '*');

        return match ($tipo) {
            'painel-do-centro' => self::CENTRO,
            '', '*' => self::JOOMLA,
            default => null,
        };
    }

    /** Primeira tela do painel com cada menu. */
    public static function inicio(string $menu): string
    {
        return $menu === self::CENTRO ? 'index.php?option=com_centro&view=inicio' : 'index.php';
    }

    /**
     * O botão, no desenho dos itens do menu lateral do Atum: com o menu recolhido, só o ícone do outro menu aparece.
     */
    public static function botao(string $atual): string
    {
        $html = '';
        foreach ([self::CENTRO => 'home', self::JOOMLA => 'joomla'] as $menu => $icone) {
            $texto = Text::_('COM_CENTRO_MENU_' . strtoupper($menu));
            if ($menu === $atual) {
                $html .= '<span class="centro-menus__opcao" aria-current="true"><span class="icon-' . $icone
                    . ' icon-fw" aria-hidden="true"></span><span class="sidebar-item-title">' . $texto
                    . '</span></span>';
                continue;
            }
            $endereco = Route::_('index.php?option=com_centro&task=menu.trocar&para=' . $menu . '&'
                . Session::getFormToken() . '=1');
            $html .= '<a class="centro-menus__opcao" href="' . $endereco . '" title="'
                . Text::sprintf('COM_CENTRO_MENU_TROCAR', $texto) . '"><span class="icon-' . $icone
                . ' icon-fw" aria-hidden="true"></span><span class="sidebar-item-title">' . $texto . '</span></a>';
        }

        return '<nav class="centro-menus item item-level-1" aria-label="' . Text::_('COM_CENTRO_MENU_ESCOLHA') . '">'
            . $html . '</nav>';
    }
}
