<?php

declare(strict_types=1);

namespace Firjan\Plugin\Workflow\Centro\Extension;

use Firjan\Component\Centro\Administrator\Dominio\Noticias\RegraDaFoto;
use Firjan\Component\Centro\Administrator\Dominio\Noticias\RegraDoMotivo;
use Firjan\Plugin\Workflow\Centro\LeitorDoArtigo;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Event\Workflow\WorkflowTransitionEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Table\Content;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * Regras de publicação (RN-31, RN-32) no salvar e na transição do fluxo, que no Joomla são eventos separados
 * (AGENTS.md, 15). É do grupo "workflow" porque o Joomla só carrega esse grupo antes da transição feita pela lista
 * de artigos. O envio pelo site não passa mais por aqui: vira notícia enviada no componente do centro (RN-30).
 */
final class RegrasDePublicacao extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    /** @var bool */
    protected $autoloadLanguage = true;

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentBeforeSave' => 'antesDeSalvar',
            'onWorkflowBeforeTransition' => 'antesDaTransicao',
        ];
    }

    public function antesDeSalvar(BeforeSaveEvent $evento): void
    {
        $artigo = $evento->getItem();
        if ($evento->getContext() !== 'com_content.article' || !$artigo instanceof Content) {
            return;
        }
        $dados = (array) $evento->getData();
        $imagens = (new Registry($artigo->images))->toArray();
        $leitor = new LeitorDoArtigo($this->getDatabase());
        $erros = $this->violacoes($leitor->tipo((int) $artigo->catid), [
            'temFoto' => ($imagens['image_intro'] ?? '') !== '',
            'imagens' => $imagens,
            'campos' => (array) ($dados['com_fields'] ?? []),
            'destino' => $leitor->destino((int) ($dados['transition'] ?? 0), (int) $artigo->state),
        ]);
        if ($erros !== []) {
            $artigo->setError(implode(' ', $this->mensagens($erros)));
            $evento->addResult(false);
        }
    }

    public function antesDaTransicao(WorkflowTransitionEvent $evento): void
    {
        if ($evento->getArgument('extension') !== 'com_content.article') {
            return;
        }
        $leitor = new LeitorDoArtigo($this->getDatabase());
        $transicao = $evento->getArgument('transition');
        foreach ((array) $evento->getArgument('pks') as $id) {
            $artigo = $leitor->artigo((int) $id);
            $erros = $this->violacoes($leitor->tipo((int) $artigo->catid), [
                'temFoto' => ($artigo->imagens['image_intro'] ?? '') !== '',
                'imagens' => $artigo->imagens,
                'campos' => $leitor->campos((int) $id),
                'destino' => $leitor->destinoDaTransicao($transicao, (int) $artigo->state),
            ]);
            if ($erros !== []) {
                $mensagens = implode(' ', $this->mensagens($erros));
                $this->getApplication()?->enqueueMessage(
                    Text::sprintf('PLG_WORKFLOW_CENTRO_TRANSICAO_RECUSADA', $artigo->titulo, $mensagens),
                    'error'
                );
                $evento->setStopTransition();
                return;
            }
        }
    }

    /**
     * @param array{temFoto: bool, imagens: array<mixed>, campos: array<mixed>,
     *              destino: array{publicando: bool, estagio: string}} $fatos
     * @return list<string>
     */
    private function violacoes(?string $tipo, array $fatos): array
    {
        $campos = $fatos['campos'];
        $destino = $fatos['destino'];
        $motivo = (int) ($campos['motivo-nao-publicacao'] ?? 0);

        return match ($tipo) {
            LeitorDoArtigo::NOTICIA => array_merge(
                RegraDaFoto::violacoes(
                    $fatos['temFoto'],
                    (string) ($fatos['imagens']['image_intro_alt'] ?? ''),
                    (string) ($campos['autorizacao-imagem'] ?? '') !== '',
                    $destino['publicando']
                ),
                RegraDoMotivo::violacoes($destino['estagio'], $motivo > 0 ? $motivo : null)
            ),
            default => [],
        };
    }

    /**
     * @param list<string> $erros
     * @return list<string>
     */
    private function mensagens(array $erros): array
    {
        return array_map(
            static fn (string $erro): string => Text::_('PLG_WORKFLOW_CENTRO_' . strtoupper($erro)),
            $erros
        );
    }
}
