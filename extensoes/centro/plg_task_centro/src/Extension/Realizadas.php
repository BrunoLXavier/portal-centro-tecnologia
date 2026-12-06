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
 * vira realizada; RN-93 e RN-101, uma vez por dia, os dados sensíveis vencidos do acesso e dos visitantes são
 * apagados; RN-104, de hora em hora, o resumo do dia vai à recepção na hora marcada.
 */
final class Realizadas extends CMSPlugin implements SubscriberInterface
{
    use TaskPluginTrait;

    public const ROTINA = 'centro.realizadas';

    /** RN-93: a rotina diária do prazo de exclusão do acesso, no mesmo plugin das tarefas do Centro. */
    public const ROTINA_DADOS_DE_ACESSO = 'centro.acessos.apagar';

    /** RN-104 e RN-101: o resumo da recepção, de hora em hora, e o prazo de exclusão dos visitantes, por dia. */
    public const ROTINA_RESUMO_DA_RECEPCAO = 'centro.visitantes.resumo';
    public const ROTINA_DADOS_DE_VISITANTES = 'centro.visitantes.apagar';

    /** RN-111: o prazo de exclusão dos dados sensíveis do pedido administrativo, uma vez por dia. */
    public const ROTINA_DADOS_ADMINISTRATIVOS = 'centro.administrativos.apagar';

    /** RN-156, RN-157: rascunhos de documentos gerados com mais de 24 horas e valores de pedidos no fim. */
    public const ROTINA_DOCUMENTOS_GERADOS = 'centro.modelos.limpar';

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
        self::ROTINA_RESUMO_DA_RECEPCAO => [
            'langConstPrefix' => 'PLG_TASK_CENTRO_RESUMO_RECEPCAO',
            'method' => 'mandarResumoDaRecepcao',
        ],
        self::ROTINA_DADOS_DE_VISITANTES => [
            'langConstPrefix' => 'PLG_TASK_CENTRO_DADOS_DE_VISITANTES',
            'method' => 'apagarDadosDeVisitantes',
        ],
        self::ROTINA_DADOS_ADMINISTRATIVOS => [
            'langConstPrefix' => 'PLG_TASK_CENTRO_DADOS_ADMINISTRATIVOS',
            'method' => 'apagarDadosAdministrativos',
        ],
        self::ROTINA_DOCUMENTOS_GERADOS => [
            'langConstPrefix' => 'PLG_TASK_CENTRO_DOCUMENTOS_GERADOS',
            'method' => 'limparDocumentosGerados',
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

    protected function mandarResumoDaRecepcao(ExecuteTaskEvent $evento): int
    {
        // O e-mail sai com os textos do site, que o agendador não carrega quando roda pelo painel ou pelo console.
        // Os textos do site e os nomes de dias e meses do Joomla vêm no idioma do site, também no console.
        $idiomaDoSite = (string) ComponentHelper::getParams('com_languages')->get('site', 'pt-BR');
        $lingua = $this->getApplication()?->getLanguage();
        $lingua?->load('joomla', JPATH_SITE, $idiomaDoSite);
        $lingua?->load('com_centro', JPATH_SITE . '/components/com_centro', $idiomaDoSite);
        $hora = (string) ComponentHelper::getParams('com_centro')->get('recepcao_hora', '07:00');
        $quantos = CentroComponent::instancia()->visitantes()->resumoDaRecepcao()->executar((int) substr($hora, 0, 2));
        $this->logTask($quantos > 0
            ? "Resumo da recepção mandado: {$quantos} visitante(s) hoje."
            : 'Resumo da recepção: fora da hora, sem e-mail da recepção ou sem visitantes hoje.');

        return Status::OK;
    }

    protected function apagarDadosDeVisitantes(ExecuteTaskEvent $evento): int
    {
        $prazo = (int) ComponentHelper::getParams('com_centro')->get('visitantes_apagar_dias', 0);
        $rotina = CentroComponent::instancia()->visitantes()->apagarDadosVencidos();
        $quantos = $rotina->executar($prazo > 0 ? $prazo : null);
        $this->logTask($prazo > 0
            ? "{$quantos} visitante(s) tiveram CPF e telefone apagados (prazo de {$prazo} dias)."
            : 'Sem prazo de exclusão dos visitantes nas opções: nada apagado.');

        return Status::OK;
    }

    protected function apagarDadosAdministrativos(ExecuteTaskEvent $evento): int
    {
        $prazo = (int) ComponentHelper::getParams('com_centro')->get('administrativo_apagar_dias', 0);
        $rotina = CentroComponent::instancia()->administrativo()->apagarSensiveis();
        $quantos = $rotina->executar($prazo > 0 ? $prazo : null);
        $this->logTask($prazo > 0
            ? "{$quantos} pedido(s) administrativo(s) tiveram os dados sensíveis apagados (prazo de {$prazo} dias)."
            : 'Sem prazo de exclusão dos pedidos administrativos nas opções: nada apagado.');

        return Status::OK;
    }

    protected function limparDocumentosGerados(ExecuteTaskEvent $evento): int
    {
        $centro = CentroComponent::instancia();
        $limpos = $centro->modelos()->limpar()->executar($centro->relogio()->agora());
        $this->logTask("{$limpos['rascunhos']} rascunho(s) de documento gerado apagado(s); "
            . "{$limpos['valores']} documento(s) de pedidos no fim tiveram os valores apagados.");

        return Status::OK;
    }
}
