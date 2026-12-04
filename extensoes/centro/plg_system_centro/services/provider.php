<?php

declare(strict_types=1);

use Firjan\Plugin\System\Centro\Extension\MenuDoPainel;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') or die;

return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(
            PluginInterface::class,
            static function (Container $container): MenuDoPainel {
                $plugin = new MenuDoPainel((array) PluginHelper::getPlugin('system', 'centro'));
                $plugin->setApplication(Factory::getApplication());

                return $plugin;
            }
        );
    }
};
