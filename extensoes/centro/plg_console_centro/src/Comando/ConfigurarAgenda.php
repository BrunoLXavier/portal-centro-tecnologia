<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

\defined('_JEXEC') or die;

/** Parte do centro:configurar da tarefa 6: agenda como página inicial e tarefa que marca as realizadas. */
trait ConfigurarAgenda
{
    private const ROTINA_REALIZADAS = 'centro.realizadas';
    private const MINUTOS_ENTRE_EXECUCOES = 15;
    private const ROTINA_DADOS_DE_ACESSO = 'centro.acessos.apagar';
    private const ROTINA_RESUMO_DA_RECEPCAO = 'centro.visitantes.resumo';
    private const ROTINA_DADOS_DE_VISITANTES = 'centro.visitantes.apagar';
    private const ROTINA_DADOS_ADMINISTRATIVOS = 'centro.administrativos.apagar';
    private const ROTINA_DOCUMENTOS_GERADOS = 'centro.modelos.limpar';

    /** O item inicial que a instalação cria passa a abrir a agenda; não sobra um "Home" solto no menu. */
    private function definirAgendaComoInicial(): void
    {
        $componente = (int) $this->extensao(['type' => 'component', 'element' => 'com_centro'])->extension_id;
        $this->garantir($this->modelo('com_menus', 'Item'), ['client_id' => 0, 'home' => 1, 'language' => '*'], [
            'menutype' => self::MENU_DO_SITE,
            'title' => 'Início',
            'alias' => 'inicio',
            'link' => 'index.php?option=com_centro&view=agenda',
            'type' => 'component',
            'component_id' => $componente,
            'published' => 1,
            'parent_id' => 1,
            'access' => self::ACESSO_PUBLICO,
            'language' => '*',
            'client_id' => 0,
            'browserNav' => 0,
            'home' => 1,
            'menuordering' => 0,
            'params' => [],
        ]);
    }

    /** RN-12; quem executa é o agendador preguiçoso, ligado por padrão (AGENTS.md, 15). */
    private function criarTarefaDasRealizadas(): void
    {
        $plugin = $this->extensao(['type' => 'plugin', 'folder' => 'task', 'element' => 'centro']);
        $plugin->enabled = 1;
        $this->gravar($plugin);
        $this->garantir($this->modelo('com_scheduler', 'Task'), ['type' => self::ROTINA_REALIZADAS], [
            'title' => 'Marcar visitas realizadas',
            'type' => self::ROTINA_REALIZADAS,
            'state' => 1,
            'execution_rules' => [
                'rule-type' => 'interval-minutes',
                'interval-minutes' => self::MINUTOS_ENTRE_EXECUCOES,
                'exec-day' => '',
                'exec-time' => '',
            ],
            'params' => [],
        ]);
        // RN-93: uma vez por dia; sem prazo nas opções, a rotina não apaga nada.
        $this->garantir($this->modelo('com_scheduler', 'Task'), ['type' => self::ROTINA_DADOS_DE_ACESSO], [
            'title' => 'Apagar dados vencidos dos pedidos de acesso',
            'type' => self::ROTINA_DADOS_DE_ACESSO,
            'state' => 1,
            'execution_rules' => [
                'rule-type' => 'interval-days',
                'interval-days' => 1,
                'exec-day' => '',
                'exec-time' => '03:00',
            ],
            'params' => [],
        ]);
        $this->criarTarefasDosVisitantes();
    }

    /**
     * RN-104: de hora em hora, e só a da hora das opções manda; RN-101, RN-111 e RN-156/RN-157: uma vez por dia, como
     * RN-93.
     */
    private function criarTarefasDosVisitantes(): void
    {
        $tarefas = [
            [self::ROTINA_RESUMO_DA_RECEPCAO, 'Mandar o resumo diário à recepção', 'interval-hours', ''],
            [
                self::ROTINA_DADOS_DE_VISITANTES,
                'Apagar CPF e telefone vencidos dos visitantes',
                'interval-days',
                '03:00',
            ],
            [
                self::ROTINA_DADOS_ADMINISTRATIVOS,
                'Apagar dados sensíveis vencidos dos pedidos administrativos',
                'interval-days',
                '03:00',
            ],
            [self::ROTINA_DOCUMENTOS_GERADOS, 'Apagar documentos gerados vencidos', 'interval-days', '03:00'],
        ];
        foreach ($tarefas as [$rotina, $titulo, $regra, $hora]) {
            $this->garantir($this->modelo('com_scheduler', 'Task'), ['type' => $rotina], [
                'title' => $titulo,
                'type' => $rotina,
                'state' => 1,
                'execution_rules' => [
                    'rule-type' => $regra,
                    $regra => 1,
                    'exec-day' => '',
                    'exec-time' => $hora,
                ],
                'params' => [],
            ]);
        }
    }
}
