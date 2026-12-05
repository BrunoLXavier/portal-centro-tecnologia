<?php

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Administrator\Infra\Listas\RepositorioDeOpcoesJoomla;
use Firjan\Component\Centro\Administrator\Infra\Noticias\EdicoesDaConecta;
use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla;
use Firjan\Component\Centro\Administrator\Infra\Predio\RepositorioDoPredioJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RegistroDeEnviosJoomla;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RelogioDoSite;
use Firjan\Component\Centro\Administrator\Infra\Visitas\RepositorioDeVisitasJoomla;
use Joomla\CMS\Component\Router\RouterFactoryInterface;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Extension\Service\Provider\RouterFactory;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

\defined('_JEXEC') or die;

// Bibliotecas de execução do componente (PHPWord, ADR 0011), postas no pacote pelo empacotamento.
if (is_file(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

/** Composição do com_centro: cada tarefa liga aqui as portas aos adaptadores que criar. */
return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\\Firjan\\Component\\Centro'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\\Firjan\\Component\\Centro'));
        $container->registerServiceProvider(new RouterFactory('\\Firjan\\Component\\Centro'));
        $container->set(
            ComponentInterface::class,
            static function (Container $container): CentroComponent {
                $componente = new CentroComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $componente->setMVCFactory($container->get(MVCFactoryInterface::class));
                $componente->setRouterFactory($container->get(RouterFactoryInterface::class));
                $componente->ligarRepositorioDeOpcoes(
                    new RepositorioDeOpcoesJoomla($container->get(DatabaseInterface::class))
                );
                $componente->ligarVisitas(
                    new RepositorioDeVisitasJoomla($container->get(DatabaseInterface::class)),
                    new RelogioDoSite((string) Factory::getApplication()->get('offset', 'America/Sao_Paulo'))
                );
                $componente->ligarRegistroDeEnvios(
                    new RegistroDeEnviosJoomla($container->get(DatabaseInterface::class))
                );
                $edicoes = new EdicoesDaConecta($container->get(DatabaseInterface::class));
                $componente->ligarEdicoes($edicoes);
                $componente->ligarNoticiasEnviadas(
                    new RepositorioDeNoticiasEnviadasJoomla($container->get(DatabaseInterface::class))
                );
                $componente->ligarPredio(new RepositorioDoPredioJoomla($container->get(DatabaseInterface::class)));

                return $componente;
            }
        );
    }
};
