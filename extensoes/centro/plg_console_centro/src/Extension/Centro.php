<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Extension;

use Firjan\Plugin\Console\Centro\Comando\Chave;
use Firjan\Plugin\Console\Centro\Comando\Configurar;
use Firjan\Plugin\Console\Centro\Comando\Exemplo;
use Joomla\Application\ApplicationEvents;
use Joomla\Application\Event\ApplicationEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Console\Application;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

final class Centro extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [ApplicationEvents::BEFORE_EXECUTE => 'registrarComandos'];
    }

    public function registrarComandos(ApplicationEvent $evento): void
    {
        $aplicacao = $evento->getApplication();
        if (!$aplicacao instanceof Application) {
            return;
        }
        $aplicacao->addCommand(new Configurar($this->getDatabase()));
        $aplicacao->addCommand(new Exemplo($this->getDatabase()));
        $aplicacao->addCommand(new Chave());
    }
}
