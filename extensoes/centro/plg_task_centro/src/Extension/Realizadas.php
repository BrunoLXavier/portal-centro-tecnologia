<?php

declare(strict_types=1);

namespace Firjan\Plugin\Task\Centro\Extension;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** RN-12: a cada 15 minutos, pelo agendador preguiçoso, aprovada com fim no passado vira realizada. */
final class Realizadas extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    public const ROTINA = 'centro.realizadas';

    /** @var array<string, array<string, string>> */
    // Lidos pelo TaskPluginTrait: a rotina é achada no mapa e o método chamado pelo nome.
    protected const TASKS_MAP = [
        self::ROTINA => [
            'langConstPrefix' => 'PLG_TASK_CENTRO_REALIZADAS',
            'method' => 'marcarRealizadas',
        ],
    ];

    /** @var bool */
    protected $autoloadLanguage = true;

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [
            'onTaskOptionsList' => 'advertiseRoutines',
            'onExecuteTask' => 'standardRoutineHandler',
            'onContentPrepareForm' => 'enhanceTaskItemForm',
        ];
    }

    protected function marcarRealizadas(ExecuteTaskEvent $evento): int
    {
        $centro = CentroComponent::instancia();
        $quantas = $centro->marcarRealizadas()->executar($centro->relogio()->agora());
        // O registro do agendador não é tela: fica em português mesmo quando o console roda em inglês.
        $this->logTask("{$quantas} visita(s) passaram a realizada.");

        return Status::OK;
    }
}
