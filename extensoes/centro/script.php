<?php

/**
 * Script do pacote: o Joomla instala plugins desligados, e sem o plugin de console
 * não há centro:configurar para o atualizar.ps1 rodar.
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
        if ($type !== 'install') {
            return true;
        }
        $plugin = new Extension(Factory::getContainer()->get(DatabaseInterface::class));
        if (!$plugin->load(['type' => 'plugin', 'folder' => 'console', 'element' => 'centro'])) {
            return false;
        }
        $plugin->enabled = 1;

        return $plugin->store();
    }
};
