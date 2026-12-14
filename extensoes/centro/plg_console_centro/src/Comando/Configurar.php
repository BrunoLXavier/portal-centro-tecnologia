<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Table\Extension;
use Joomla\Console\Command\AbstractCommand;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use RuntimeException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

\defined('_JEXEC') or die;

/**
 * Monta a estrutura nativa do site; rodar de novo atualiza sem duplicar.
 * Cada tarefa do plano acrescenta aqui os campos, menus e módulos do recurso que cria.
 */
final class Configurar extends AbstractCommand
{
    use ComConfiguracaoGlobal;
    use ComModelosDoJoomla;
    use ConfigurarBarraDoPainel;
    use ConfigurarAgenda;
    use ConfigurarBlocos;
    use ConfigurarConecta;
    use ConfigurarInicial;
    use ConfigurarListas;
    use ConfigurarListasDoForms;
    use ConfigurarMenus;
    use ConfigurarNoticias;
    use ConfigurarPainel;
    use ConfigurarPermissoes;
    use ConfigurarProducao;
    use ConfigurarTema;

    /** @var string */
    protected static $defaultName = 'centro:configurar';

    private const GRUPO_REGISTRADOS = 2;
    private const GRUPO_GERENTES = 6;
    private const FLUXO = 'com_content.article';
    private const IDIOMA = 'pt-BR';

    /** Árvore de categorias de artigos: [título, apelido, filhas]. */
    private const CATEGORIAS = [
        ['Notícias', 'noticias', [
            ['Comunicados', 'comunicados', []],
            ['Reconhecimentos', 'reconhecimentos', []],
            ['Eventos', 'eventos', []],
            ['Colunas', 'colunas', [['Além do Crachá', 'alem-do-cracha', []]]],
        ]],
        ['Conecta News', 'conecta-news', []],
        ['Blocos da página inicial', 'blocos-da-pagina-inicial', [
            ['Números', 'numeros', []],
        ]],
    ];

    public function __construct(private readonly DatabaseInterface $banco)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription(
            'Cria ou atualiza grupos, categorias, fluxo de pautas, listas, campos, menus, tema e configuração do site.'
        );
        $this->addOption('producao', null, InputOption::VALUE_NONE, 'Só HTTPS e tarefas pelo cron da VM (ADR 0009).');
    }

    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $this->entrarComoSuperusuario();
        $this->criarGrupos();
        $this->criarCategorias(self::CATEGORIAS, 1, '');
        $this->criarFluxoDePautas();
        $this->ajustarConfiguracaoGlobal((bool) $input->getOption('producao'));
        $this->definirIdiomaPadrao();
        $this->preencherOpcoesDoSite();
        $this->configurarListas();
        $this->configurarListasDoForms();
        $this->criarMenus();
        $this->criarItemEntrar();
        $this->configurarNoticias();
        $this->configurarConecta();
        $this->configurarBlocos();
        $this->configurarPermissoes();
        $this->integrarAchados();
        $this->configurarPainel();
        $this->definirAgendaComoInicial();
        $this->criarTarefaDasRealizadas();
        $this->definirTemaPadrao();
        $this->prepararEntradaDoPainel();
        $this->ajustarBarraDoPainel();
        (new SymfonyStyle($input, $output))->success('Site configurado.');

        return 0;
    }

    /** Contribuidor envia pautas no site; Administração entra no painel (RN-50); Manutenção, só na manutenção. */
    private function criarGrupos(): void
    {
        $grupos = $this->modelo('com_users', 'Group');
        $contribuidor = $this->garantir(
            $grupos,
            ['title' => 'Contribuidor'],
            ['title' => 'Contribuidor', 'parent_id' => self::GRUPO_REGISTRADOS]
        );
        $administracao = $this->garantir(
            $grupos,
            ['title' => 'Administração'],
            ['title' => 'Administração', 'parent_id' => self::GRUPO_GERENTES]
        );
        // RF-15: filho de Registrado, não de Gerente, para não herdar o painel inteiro; entra só na manutenção.
        // RF-56, RF-58, RF-61 e RF-80: Segurança, Recepção, Financeiro, Notícias e Visitas e eventos seguem o mesmo
        // desenho.
        foreach (['Manutenção', 'Segurança', 'Recepção', 'Financeiro', 'Notícias', 'Visitas e eventos'] as $equipe) {
            $dados = ['title' => $equipe, 'parent_id' => self::GRUPO_REGISTRADOS];
            $this->garantir($grupos, ['title' => $equipe], $dados);
        }
        $niveis = $this->modelo('com_users', 'Level');
        $this->garantir($niveis, ['title' => 'Contribuidor'], [
            'title' => 'Contribuidor',
            'rules' => [$contribuidor, $administracao, self::GRUPO_SUPERUSUARIOS],
        ]);
        $this->garantir($niveis, ['title' => 'Administração'], [
            'title' => 'Administração',
            'rules' => [$administracao, self::GRUPO_SUPERUSUARIOS],
        ]);
    }

    /** @param list<array{string, string, array<mixed>}> $categorias */
    private function criarCategorias(array $categorias, int $pai, string $caminhoDoPai): void
    {
        $modelo = $this->modelo('com_categories', 'Category');
        foreach ($categorias as [$titulo, $apelido, $filhas]) {
            $caminho = ltrim($caminhoDoPai . '/' . $apelido, '/');
            $id = $this->garantir($modelo, ['path' => $caminho, 'extension' => 'com_content'], [
                'title' => $titulo,
                'alias' => $apelido,
                'parent_id' => $pai,
                'extension' => 'com_content',
                'published' => 1,
                'language' => '*',
            ]);
            /** @var list<array{string, string, array<mixed>}> $filhas */
            $this->criarCategorias($filhas, $id, $caminho);
        }
    }

    /** Estágios provados na tarefa 1; o fluxo é ligado às categorias de Notícias na tarefa 9. */
    private function criarFluxoDePautas(): void
    {
        $fluxo = $this->garantir(
            $this->modelo('com_workflow', 'Workflow'),
            ['title' => 'Pautas', 'extension' => self::FLUXO],
            ['title' => 'Pautas', 'extension' => self::FLUXO, 'published' => 1, 'description' => '']
        );
        $this->garantirEstagio($fluxo, 'Em revisão', true);
        $publicada = $this->garantirEstagio($fluxo, 'Publicada', false);
        $naoPublicada = $this->garantirEstagio($fluxo, 'Não publicada', false);
        $this->garantirTransicao($fluxo, 'Publicar', $publicada, '1');
        $this->garantirTransicao($fluxo, 'Não publicar', $naoPublicada, '0');
    }

    private function garantirEstagio(int $fluxo, string $titulo, bool $inicial): int
    {
        $estagios = $this->modelo('com_workflow', 'Stage');
        $chave = ['workflow_id' => $fluxo, 'title' => $titulo];
        if ($inicial && !$estagios->getTable()->load($chave)) {
            // Todo fluxo novo nasce com um estágio padrão; ele vira o inicial.
            $chave = ['workflow_id' => $fluxo, 'default' => 1];
        }

        return $this->garantir($estagios, $chave, [
            'workflow_id' => $fluxo,
            'title' => $titulo,
            'description' => '',
            'published' => 1,
            'default' => (int) $inicial,
        ]);
    }

    private function garantirTransicao(int $fluxo, string $titulo, int $destino, string $estado): void
    {
        $this->garantir($this->modelo('com_workflow', 'Transition'), ['workflow_id' => $fluxo, 'title' => $titulo], [
            'workflow_id' => $fluxo,
            'title' => $titulo,
            'description' => '',
            'from_stage_id' => -1,
            'to_stage_id' => $destino,
            'published' => 1,
            'options' => ['publishing' => $estado],
        ]);
    }

    /**
     * Fuso de São Paulo, e-mail só para os avisos (RN-52, ADR 0006), sem cadastro aberto (RN-50) e sem envio de
     * estatísticas (RN-82). Com --producao, também só HTTPS e agendador pelo cron (RF-65, RF-66).
     */
    private function ajustarConfiguracaoGlobal(bool $producao): void
    {
        // frontediting=0: sem "Editar módulo" sobre os blocos para quem tem permissão no painel (chamado 13).
        $this->gravarConfiguracao([
            'offset' => 'America/Sao_Paulo',
            'frontediting' => 0,
            ...CorreioDoAmbiente::opcoes(),
            ...$this->mensagemDeManutencao(),
            ...($producao ? $this->opcoesDaProducao() : []),
        ]);
        if ($producao) {
            $this->desligarAgendadorPreguicoso();
        }
        $this->ajustarParametros('com_users', ['allowUserRegistration' => 0]);
        $this->ajustarParametros('com_content', ['workflow_enabled' => 1]);
        $estatisticas = $this->extensao(['type' => 'plugin', 'folder' => 'system', 'element' => 'stats']);
        $estatisticas->enabled = 0;
        $this->gravar($estatisticas);
    }

    /**
     * A instalação nasce com a mensagem de site fora do ar em inglês: troca só essa, sem mexer na que a administração
     * escreveu na Configuração global (tela de manutenção, tpl_centro/offline.php).
     *
     * @return array<string, string>
     */
    private function mensagemDeManutencao(): array
    {
        $classe = 'JConfig';
        $atual = (string) ((new $classe())->offline_message ?? ''); // @phpstan-ignore class.notFound

        return str_starts_with($atual, 'This site is down for maintenance') ? ['offline_message' =>
            'O site do Centro de Tecnologia está em manutenção. Enquanto isso, fale com a recepção do prédio.'] : [];
    }

    /** Site e painel em pt-BR; o pacote de idioma é instalado antes pelo atualizar.ps1 (PEN-005). */
    private function definirIdiomaPadrao(): void
    {
        foreach ([0, 1] as $cliente) {
            $this->extensao(['type' => 'language', 'element' => self::IDIOMA, 'client_id' => $cliente]);
        }
        $this->ajustarParametros('com_languages', ['site' => self::IDIOMA, 'administrator' => self::IDIOMA]);
    }

    /**
     * O instalador não grava os padrões das opções de cada tela (forms/opcoes_*.xml, RN-170); gravados aqui, quem
     * lê as opções não repete os padrões no código. Valor que a administração já salvou fica como está.
     */
    private function preencherOpcoesDoSite(): void
    {
        $extensao = $this->extensao(['type' => 'component', 'element' => 'com_centro']);
        $opcoes = new Registry($extensao->params);
        $campos = [];
        foreach (glob(JPATH_ADMINISTRATOR . '/components/com_centro/forms/opcoes_*.xml') ?: [] as $arquivo) {
            $xml = simplexml_load_file($arquivo);
            $campos = [...$campos, ...(($xml === false ? null : $xml->xpath('//field[@default]')) ?? [])];
        }
        foreach ($campos as $campo) {
            $nome = (string) $campo['name'];
            $padrao = (string) $campo['default'];
            if (!$opcoes->exists($nome)) {
                // A tela grava caixas de seleção múltipla como lista; o padrão segue o mesmo formato.
                $opcoes->set($nome, (string) $campo['type'] === 'checkboxes' ? explode(',', $padrao) : $padrao);
            }
        }
        $extensao->params = $opcoes->toString();
        $this->gravar($extensao);
    }

    /** @param array<string, int|string> $parametros */
    private function ajustarParametros(string $componente, array $parametros): void
    {
        $extensao = $this->extensao(['type' => 'component', 'element' => $componente]);
        $extensao->params = (new Registry($extensao->params))->loadArray($parametros)->toString();
        $this->gravar($extensao);
    }

    /** @param array<string, int|string> $chave */
    private function extensao(array $chave): Extension
    {
        $extensao = new Extension($this->banco);
        if (!$extensao->load($chave)) {
            throw new RuntimeException('Extensão não encontrada: ' . implode('/', $chave));
        }

        return $extensao;
    }

    private function gravar(Extension $extensao): void
    {
        if (!$extensao->store()) {
            throw new RuntimeException("Falha ao gravar a extensão {$extensao->element}.");
        }
    }
}
