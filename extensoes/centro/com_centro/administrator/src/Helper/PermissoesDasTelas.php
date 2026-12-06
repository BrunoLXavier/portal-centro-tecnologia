<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * Qual permissão cada tela do Centro no painel exige (RF-15, RF-56, RF-58, RF-61, RF-63, RF-72): os grupos Manutenção,
 * Segurança, Recepção e Financeiro entram no componente, mas cada um vê só a sua lista. Vale para abrir a tela
 * (DisplayController) e para mostrar o item no menu do painel (plg_system_centro).
 */
final class PermissoesDasTelas
{
    /** @var array<string, array{string, string}> a tela da lista, na ordem do submenu, com a ação e o componente */
    private const LISTAS = [
        'visitas' => ['centro.visitas.gerir', 'com_centro'],
        'manutencoes' => ['centro.manutencao.gerir', 'com_centro'],
        'acessos' => ['centro.acesso.ver', 'com_centro'],
        'visitantesdodia' => ['centro.visitantes.ver', 'com_centro'],
        'administrativos' => ['centro.administrativo.gerir', 'com_centro'],
        // RF-72: Cadastros reúne as listas de opções e as telas do prédio, com a mesma permissão.
        'cadastros' => ['centro.listas.gerir', 'com_centro'],
        'formularios' => ['centro.formularios.gerir', 'com_centro'],
        'noticiasenviadas' => ['core.create', 'com_content'],
    ];

    /** @var array<string, string> cada tela de item, ou de apoio, e a lista a que pertence */
    private const DA_LISTA = [
        'visita' => 'visitas',
        'manutencao' => 'manutencoes',
        'acesso' => 'acessos',
        'visitanteavulso' => 'visitantesdodia',
        'administrativo' => 'administrativos',
        'opcoes' => 'cadastros',
        'opcao' => 'cadastros',
        'sugestoes' => 'cadastros',
        'unidades' => 'cadastros',
        'unidade' => 'cadastros',
        'tiposadministrativos' => 'cadastros',
        'coordenacoes' => 'cadastros',
        'coordenacao' => 'cadastros',
        'coordenadores' => 'cadastros',
        'coordenador' => 'cadastros',
        'modelos' => 'cadastros',
        'modelo' => 'cadastros',
        'noticiaenviada' => 'noticiasenviadas',
        'formulario' => 'formularios',
    ];

    public static function podeVer(User $usuario, string $tela): bool
    {
        $lista = self::DA_LISTA[$tela] ?? $tela;
        if (!isset(self::LISTAS[$lista])) {
            return true;
        }
        [$acao, $componente] = self::LISTAS[$lista];

        return $usuario->authorise($acao, $componente);
    }

    /** A primeira lista que a pessoa pode ver, para quem abre o Centro sem dizer a tela. */
    public static function primeiraVisivel(User $usuario): ?string
    {
        foreach (array_keys(self::LISTAS) as $lista) {
            if (self::podeVer($usuario, $lista)) {
                return $lista;
            }
        }

        return null;
    }
}
