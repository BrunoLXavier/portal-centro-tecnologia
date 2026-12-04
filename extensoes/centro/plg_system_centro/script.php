<?php

/**
 * Script do plugin: o Joomla instala plugins desligados, e sem ele o menu do painel mostra ao grupo Manutenção
 * telas que ele não abre (RF-15). Liga-o na primeira instalação, também quando ele chega numa atualização do pacote;
 * depois, quem decide é a administração.
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

return new class () implements InstallerScriptInterface {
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
        $plugin = new Extension(Factory::getContainer()->get(DatabaseInterface::class));
        if ($type !== 'install' || !$plugin->load(['type' => 'plugin', 'folder' => 'system', 'element' => 'centro'])) {
            return true;
        }
        $plugin->enabled = 1;

        return $plugin->store();
    }
};
