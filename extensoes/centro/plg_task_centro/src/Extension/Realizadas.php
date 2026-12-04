<?php

declare(strict_types=1);

namespace Firjan\Plugin\Task\Centro\Extension;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Component\Scheduler\Administrator\Event\ExecuteTaskEvent;
use Joomla\Component\Scheduler\Administrator\Task\Status;
use Joomla\Component\Scheduler\Administrator\Traits\TaskPluginTrait;
use Joomla\Event\SubscriberInterface;

\defined('_JEXEC') or die;

/**
 * As tarefas agendadas do Centro, pelo agendador preguiçoso: RN-12, a cada 15 minutos, aprovada com fim no passado
 * vira realizada; RN-93, uma vez por dia, os dados sensíveis dos pedidos de acesso vencidos são apagados.
 */
final class Realizadas extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    public const ROTINA = 'centro.realizadas';

    /** RN-93: a rotina diária do prazo de exclusão do acesso, no mesmo plugin das tarefas do Centro. */
    public const ROTINA_DADOS_DE_ACESSO = 'centro.acessos.apagar';

    /** @var array<string, array<string, string>> */
    // Lidos pelo TaskPluginTrait: a rotina é achada no mapa e o método chamado pelo nome.
    protected const TASKS_MAP = [
        self::ROTINA => [
            'langConstPrefix' => 'PLG_TASK_CENTRO_REALIZADAS',
            'method' => 'marcarRealizadas',
        ],
        self::ROTINA_DADOS_DE_ACESSO => [
            'langConstPrefix' => 'PLG_TASK_CENTRO_DADOS_DE_ACESSO',
            'method' => 'apagarDadosDeAcesso',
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

    protected function apagarDadosDeAcesso(ExecuteTaskEvent $evento): int
    {
        $prazo = (int) ComponentHelper::getParams('com_centro')->get('acesso_apagar_dias', 0);
        $quantos = CentroComponent::instancia()->acesso()->apagarDadosVencidos()->executar($prazo > 0 ? $prazo : null);
        $this->logTask($prazo > 0
            ? "{$quantos} pedido(s) de acesso tiveram CPF e arquivos apagados (prazo de {$prazo} dias)."
            : 'Sem prazo de exclusão nas opções: nada apagado.');

        return Status::OK;
    }
}
