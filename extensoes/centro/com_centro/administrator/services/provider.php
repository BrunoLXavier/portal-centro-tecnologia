<?php

declare(strict_types=1);

use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') or die;

/** Composição do com_centro: cada tarefa liga aqui as portas aos adaptadores que criar. */
return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Firjan\\Component\\Centro'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Firjan\\Component\\Centro'));
        $container->set(
            ComponentInterface::class,
            static function (Container $container): MVCComponent {
                $componente = new MVCComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $componente->setMVCFactory($container->get(MVCFactoryInterface::class));

                return $componente;
            }
        );
    }
};
