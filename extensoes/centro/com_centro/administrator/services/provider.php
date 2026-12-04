<?php

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Listas\RepositorioDeOpcoesJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RelogioDoSite;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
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
            static function (Container $container): CentroComponent {
                $componente = new CentroComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $componente->setMVCFactory($container->get(MVCFactoryInterface::class));
                $componente->ligarRepositorioDeOpcoes(
                    new RepositorioDeOpcoesJoomla($container->get(DatabaseInterface::class))
                );
                $componente->ligarVisitas(
                    new RepositorioDeVisitasJoomla($container->get(DatabaseInterface::class)),
                    new RelogioDoSite((string) Factory::getApplication()->get('offset', 'America/Sao_Paulo'))
                );

                return $componente;
            }
        );
    }
};
