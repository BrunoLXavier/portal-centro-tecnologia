<?php

/**
 * Script do plugin: liga-o e cria a tarefa diária "Apagar capturas vencidas" na primeira instalação (RN-ACH-11), para
 * a retenção valer também num Joomla sem o site do Centro. Se o agendador recusar, a tarefa pode ser criada em
 * Sistema › Tarefas agendadas.
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

return new class () implements InstallerScriptInterface {
    private const ROTINA = 'achados.retencao';

    public function install(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function update(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function uninstall(InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        return true;
    }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $plugin = new Extension($banco);
        if ($type !== 'install' || !$plugin->load(['type' => 'plugin', 'folder' => 'task', 'element' => 'achados'])) {
            return true;
        }
        $plugin->enabled = 1;
        $plugin->store();
        $this->criarTarefa($banco);

        return true;
    }

    /** Direto na tabela do agendador: no instalador, o modelo de tarefas recusa por falta de identidade. */
    private function criarTarefa(DatabaseInterface $banco): void
    {
        $existe = $banco->setQuery(
            $banco->getQuery(true)->select('COUNT(*)')->from($banco->quoteName('#__scheduler_tasks'))
                ->where($banco->quoteName('type') . ' = ' . $banco->quote(self::ROTINA))
        )->loadResult();
        if ((int) $existe > 0) {
            return;
        }
        $agora = Factory::getDate();
        // Mesmo formato que o modelo de tarefas grava: regra legível e a expressão do agendador.
        $regras = ['type' => 'interval', 'exp' => 'P1D'];
        $tarefa = (object) [
            'asset_id' => 0,
            'title' => 'Apagar capturas vencidas dos achados',
            'type' => self::ROTINA,
            'execution_rules' => json_encode(['rule-type' => 'interval-days', 'interval-days' => '1',
                'exec-day' => $agora->format('d'), 'exec-time' => '03:00']),
            'cron_rules' => json_encode($regras),
            'state' => 1,
            'last_exit_code' => 0,
            'times_executed' => 0,
            'times_failed' => 0,
            'locked' => null,
            'priority' => 0,
            'ordering' => 0,
            'cli_exclusive' => 0,
            'params' => '{"individual_log":false,"log_file":"","notifications":{}}',
            'note' => '',
            'created' => $agora->toSql(),
            'created_by' => 0,
            'next_execution' => $agora->modify('+1 day')->toSql(),
        ];
        $banco->insertObject('#__scheduler_tasks', $tarefa);
    }
};
