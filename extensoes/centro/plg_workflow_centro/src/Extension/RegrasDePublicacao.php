<?php

declare(strict_types=1);

namespace Firjan\Plugin\Workflow\Centro\Extension;

use Firjan\Component\Centro\Administrator\Dominio\Noticias\RegraDaFoto;
use Firjan\Component\Centro\Administrator\Dominio\Noticias\RegraDoCase;
use Firjan\Component\Centro\Administrator\Dominio\Noticias\RegraDoMotivo;
use Firjan\Plugin\Workflow\Centro\FotoDaPauta;
use Firjan\Plugin\Workflow\Centro\LeitorDoArtigo;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Event\Model\AfterSaveEvent;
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
 * Regras de publicação (RN-31, RN-32, RN-41) no salvar e na transição do fluxo, que no Joomla são eventos
 * separados (AGENTS.md, 15). É do grupo "workflow" porque o Joomla só carrega esse grupo antes da transição
 * feita pela lista de artigos. No envio da pauta pelo site, recebe a foto e guarda a categoria sugerida.
 */
final class RegrasDePublicacao extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    public const ERROS_DA_PAUTA = 'centro.pauta.erros';
    private const CONTEXTOS = ['com_content.article', 'com_content.form'];

    /** @var bool */
    protected $autoloadLanguage = true;

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentBeforeSave' => 'antesDeSalvar',
            'onContentAfterSave' => 'depoisDeSalvar',
            'onWorkflowBeforeTransition' => 'antesDaTransicao',
        ];
    }

    public function antesDeSalvar(BeforeSaveEvent $evento): void
    {
        $contexto = $evento->getContext();
        $artigo = $evento->getItem();
        if (!in_array($contexto, self::CONTEXTOS, true) || !$artigo instanceof Content) {
            return;
        }
        $dados = (array) $evento->getData();
        $foto = $contexto === 'com_content.form' ? $this->fotoEnviada() : null;
        $imagens = (new Registry($artigo->images))->toArray();
        $erros = $this->errosDaFoto($foto);
        $leitor = new LeitorDoArtigo($this->getDatabase());
        $erros = array_merge($erros, $this->violacoes($leitor->tipo((int) $artigo->catid), [
            'temFoto' => ($imagens['image_intro'] ?? '') !== '' || $foto?->enviada() === true,
            'imagens' => $imagens,
            'campos' => (array) ($dados['com_fields'] ?? []),
            'destino' => $leitor->destino((int) ($dados['transition'] ?? 0), (int) $artigo->state),
        ]));
        if ($erros !== []) {
            $this->recusar($evento, $artigo, $erros, $contexto);
            return;
        }
        if ($foto !== null && $foto->enviada()) {
            $this->anexarFoto($artigo, $foto, $imagens);
        }
    }

    /** No envio pelo site, a categoria escolhida pelo autor fica guardada para a tela 24. */
    public function depoisDeSalvar(AfterSaveEvent $evento): void
    {
        $artigo = $evento->getItem();
        if ($evento->getContext() !== 'com_content.form' || !$evento->getIsNew() || !$artigo instanceof Content) {
            return;
        }
        $leitor = new LeitorDoArtigo($this->getDatabase());
        $leitor->guardarCategoriaSugerida((int) $artigo->id, (int) $artigo->catid);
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
            LeitorDoArtigo::CASE => RegraDoCase::violacoes(
                (string) ($campos['liberado-divulgacao'] ?? '0') === '1',
                $destino['publicando']
            ),
            default => [],
        };
    }

    /** @param list<string> $erros */
    private function recusar(BeforeSaveEvent $evento, Content $artigo, array $erros, string $contexto): void
    {
        if ($contexto === 'com_content.form') {
            // A tela 7 mostra cada erro ao lado do seu campo; o Joomla devolve o texto digitado.
            $aplicacao = $this->getApplication();
            if ($aplicacao instanceof CMSApplication) {
                // Na sessão, e não no estado do usuário: gravar ali apagava o texto que o Joomla guarda para devolver.
                $aplicacao->getSession()->set(self::ERROS_DA_PAUTA, array_combine($erros, $this->mensagens($erros)));
            }
            $artigo->setError(Text::_('PLG_WORKFLOW_CENTRO_REVEJA'));
        } else {
            $artigo->setError(implode(' ', $this->mensagens($erros)));
        }
        $evento->addResult(false);
    }

    /** @param array<mixed> $imagens */
    private function anexarFoto(Content $artigo, FotoDaPauta $foto, array $imagens): void
    {
        $caminho = $foto->gravar();
        $imagens['image_intro'] = $caminho;
        $imagens['image_fulltext'] = $caminho;
        $imagens['image_fulltext_alt'] = $imagens['image_intro_alt'] ?? '';
        $artigo->images = (string) json_encode($imagens);
    }

    /** @return list<string> */
    private function errosDaFoto(?FotoDaPauta $foto): array
    {
        $erro = $foto !== null && $foto->enviada() ? $foto->erro() : null;

        return $erro === null ? [] : [$erro];
    }

    private function fotoEnviada(): FotoDaPauta
    {
        $arquivos = (array) $this->getApplication()?->getInput()->files->get('jform', [], 'raw');

        return new FotoDaPauta((array) ($arquivos['foto'] ?? []));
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
