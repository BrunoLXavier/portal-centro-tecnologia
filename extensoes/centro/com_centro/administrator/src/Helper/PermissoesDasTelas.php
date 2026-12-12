<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * Qual permissão cada tela do Centro no painel exige (RF-15, RF-56, RF-58, RF-61, RF-63, RF-76): os grupos Manutenção,
 * Segurança, Recepção e Financeiro entram no componente, mas cada um vê só a sua lista. Vale para abrir a tela
 * (DisplayController) e para mostrar o item no menu do painel (plg_system_centro).
 */
final class PermissoesDasTelas
{
    /** @var array<string, array{string, string}> a tela da lista, com a ação e o componente */
    private const LISTAS = [
        'visitas' => ['centro.visitas.gerir', 'com_centro'],
        'manutencoes' => ['centro.manutencao.gerir', 'com_centro'],
        'acessos' => ['centro.acesso.ver', 'com_centro'],
        'visitantesdodia' => ['centro.visitantes.ver', 'com_centro'],
        'administrativos' => ['centro.administrativo.gerir', 'com_centro'],
        // RF-76: as listas, as telas do prédio e as de configuração dos pedidos têm a mesma permissão.
        'opcoes' => ['centro.listas.gerir', 'com_centro'],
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
        'opcao' => 'opcoes',
        'sugestoes' => 'opcoes',
        'equipes' => 'opcoes',
        'unidade' => 'opcoes',
        'tiposadministrativos' => 'opcoes',
        'coordenacao' => 'opcoes',
        'coordenador' => 'opcoes',
        'modelos' => 'opcoes',
        'modelo' => 'opcoes',
        'noticiaenviada' => 'noticiasenviadas',
        'formulario' => 'formularios',
    ];

    /** @var list<string> telas que todo quem entra no componente abre */
    private const LIVRES = ['inicio'];

    public static function podeVer(User $usuario, string $tela): bool
    {
        // O Joomla acha a classe da tela por ucfirst(), então "Visitantesdodia" abre a mesma tela que
        // "visitantesdodia": a consulta não pode diferenciar maiúsculas, e tela desconhecida é recusada.
        $tela = strtolower($tela);
        if (in_array($tela, self::LIVRES, true)) {
            return true;
        }
        $lista = self::DA_LISTA[$tela] ?? $tela;
        if (!isset(self::LISTAS[$lista])) {
            return false;
        }
        [$acao, $componente] = self::LISTAS[$lista];

        return $usuario->authorise($acao, $componente);
    }
}
