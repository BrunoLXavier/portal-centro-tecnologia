<?php

declare(strict_types=1);

namespace Blx\Plugin\Task\Achados\Extension;

use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use DateTimeImmutable;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/** RN-ACH-11: rotina diária que apaga as capturas vencidas; o registro do chamado continua. */
final class RetencaoDasCapturas extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    public const ROTINA = 'achados.retencao';

    /** @var array<string, array<string, string>> */
    // Lidos pelo TaskPluginTrait: a rotina é achada no mapa e o método chamado pelo nome.
    protected const TASKS_MAP = [
        self::ROTINA => [
            'langConstPrefix' => 'PLG_TASK_ACHADOS_RETENCAO',
            'method' => 'apagarVencidas',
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

    protected function apagarVencidas(ExecuteTaskEvent $evento): int
    {
        $apagadas = AchadosComponent::instancia()->apagarImagensVencidas()->executar(new DateTimeImmutable());
        $this->logTask("{$apagadas} captura(s) vencida(s) apagada(s).");

        return Status::OK;
    }
}
