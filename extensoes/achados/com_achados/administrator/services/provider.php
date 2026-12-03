<?php

declare(strict_types=1);

use Blx\Component\Achados\Administrator\Aplicacao\Portas\Auditoria;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Listas;
use Blx\Component\Achados\Administrator\Aplicacao\Portas\Parametros;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Blx\Component\Achados\Administrator\Infra\ArmazemEmPasta;
use Blx\Component\Achados\Administrator\Infra\AuditoriaNoRegistro;
use Blx\Component\Achados\Administrator\Infra\ConsultaDeAchados;
use Blx\Component\Achados\Administrator\Infra\ListasDoComponente;
use Blx\Component\Achados\Administrator\Infra\ParametrosDoComponente;
use Blx\Component\Achados\Administrator\Infra\RepositorioDeAchadosJoomla;
use Joomla\CMS\Dispatcher\ComponentDispatcherFactoryInterface;
use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Extension\Service\Provider\ComponentDispatcherFactory;
use Joomla\CMS\Extension\Service\Provider\MVCFactory;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Event\Event;

\defined('_JEXEC') or die;

/**
 * Composição do com_achados. Pontos de extensão (RN-ACH-13): o evento onAchadosAdaptadores deixa um plugin do
 * hospedeiro (grupos "achados" ou "system") pôr as suas implementações de Parametros, Listas e Auditoria nos
 * argumentos de mesmo nome; sem resposta, valem as do componente.
 */
return new class () implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->registerServiceProvider(new MVCFactory('\Blx\Component\Achados'));
        $container->registerServiceProvider(new ComponentDispatcherFactory('\Blx\Component\Achados'));
        $container->set(
            ComponentInterface::class,
            static function (Container $container): AchadosComponent {
                $componente = new AchadosComponent($container->get(ComponentDispatcherFactoryInterface::class));
                $componente->setMVCFactory($container->get(MVCFactoryInterface::class));
                $padrao = new ParametrosDoComponente();
                PluginHelper::importPlugin('achados');
                $vazios = ['parametros' => null, 'listas' => null, 'auditoria' => null];
                $evento = new Event('onAchadosAdaptadores', $vazios);
                Factory::getApplication()->getDispatcher()->dispatch('onAchadosAdaptadores', $evento);
                $parametros = $evento->getArgument('parametros');
                $listas = $evento->getArgument('listas');
                $auditoria = $evento->getArgument('auditoria');
                $componente->ligar(
                    $parametros instanceof Parametros ? $parametros : $padrao,
                    $listas instanceof Listas ? $listas : new ListasDoComponente(),
                    $auditoria instanceof Auditoria ? $auditoria : new AuditoriaNoRegistro()
                );
                $banco = $container->get(DatabaseInterface::class);
                $componente->ligarArmazenamento(
                    new RepositorioDeAchadosJoomla($banco),
                    new ArmazemEmPasta($padrao->pastaDasCapturas()),
                    new ConsultaDeAchados($banco)
                );

                return $componente;
            }
        );
    }
};
