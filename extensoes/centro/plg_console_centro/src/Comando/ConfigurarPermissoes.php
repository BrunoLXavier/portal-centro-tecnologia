<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Extension;
use Joomla\Database\ParameterType;
use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Permissões dos grupos Administração (6.8), Manutenção (RF-15), Segurança (RF-56), Recepção (RF-58), Notícias e
 * Visitas e eventos (RF-80): no Joomla, o Gerente só administra os componentes que lhe dão "Acessar a interface
 * administrativa"; sem isto, a Administração recebe 403 na agenda de visitas e nos achados. O com_achados recebe as
 * permissões pelo nome, sem o Centro importar o componente (ADR 0005); sem ele, fica de fora.
 */
trait ConfigurarPermissoes
{
    private const NIVEL_ESPECIAL = 3;
    private const GRUPO_PUBLICO = 1;

    /** @var array<string, list<string>> */
    private static array $permissoesDaAdministracao = [
        'com_centro' => [
            'core.manage',
            'core.options',
            'centro.visitas.gerir',
            'centro.listas.gerir',
            'centro.manutencao.gerir',
            'centro.acesso.ver',
            'centro.visitantes.ver',
            'centro.administrativo.gerir',
            'centro.formularios.gerir',
        ],
        'com_achados' => ['core.manage', 'achados.gerir'],
        // Grupo "Site" do menu (RN-162; Bruno, 06/12/2026): os blocos da Página inicial e os usuários. Criar, editar
        // e publicar o Gerente (pai da Administração) já tem na raiz; pôr alguém no Super Users exige core.admin.
        'com_modules' => ['core.manage'],
        'com_users' => ['core.manage'],
    ];

    /**
     * O com_achados mostra a versão do site nos dados técnicos (RN-ACH-04) e ganha o item "Meus achados" (tela 14),
     * só para quem entrou.
     */
    private function integrarAchados(): void
    {
        $achados = new Extension($this->banco);
        $pacote = new Extension($this->banco);
        $instalados = $achados->load(['type' => 'component', 'element' => 'com_achados'])
            && $pacote->load(['type' => 'package', 'element' => 'pkg_centro']);
        if (!$instalados) {
            return;
        }
        $versao = (string) (new Registry($pacote->manifest_cache))->get('version', '');
        $opcoes = new Registry($achados->params);
        $opcoes->set('versao_site', $versao);
        $achados->params = $opcoes->toString();
        $this->gravar($achados);
        $this->garantirItemDeMenu('Meus achados', 'meus-achados', 'index.php?option=com_achados&view=meusachados', [
            'access' => self::ACESSO_REGISTRADOS,
        ]);
    }

    private function configurarPermissoes(): void
    {
        $administracao = $this->grupo('Administração');
        foreach (self::$permissoesDaAdministracao as $componente => $acoes) {
            $this->permitir($componente, $acoes, $administracao);
        }
        // RF-15: o grupo Manutenção entra no painel e no Centro, onde só a manutenção lhe abre (PermissoesDasTelas).
        $manutencao = $this->grupo('Manutenção');
        $this->permitir('root.1', ['core.login.admin'], $manutencao);
        $this->permitir('com_centro', ['core.manage', 'centro.manutencao.gerir'], $manutencao);
        // RF-56: o grupo Segurança vê só o acesso, e só ele decifra o CPF, abre os arquivos e muda o estado.
        $seguranca = $this->grupo('Segurança');
        $this->permitir('root.1', ['core.login.admin'], $seguranca);
        $this->permitir('com_centro', [
            'core.manage',
            'centro.acesso.ver',
            'centro.acesso.decifrar',
            'centro.acesso.estado',
        ], $seguranca);
        // RF-58: a Recepção vê só os visitantes, com o CPF inteiro, e cadastra avulsos.
        $recepcao = $this->grupo('Recepção');
        $this->permitir('root.1', ['core.login.admin'], $recepcao);
        $this->permitir('com_centro', ['core.manage', 'centro.visitantes.ver'], $recepcao);
        // RF-61: o Financeiro vê só o administrativo, com os dados sensíveis, e muda o estado.
        $financeiro = $this->grupo('Financeiro');
        $this->permitir('root.1', ['core.login.admin'], $financeiro);
        $this->permitir('com_centro', ['core.manage', 'centro.administrativo.gerir'], $financeiro);
        $noticias = $this->grupo('Notícias');
        $visitas = $this->grupo('Visitas e eventos');
        $this->permitirNoticiasEVisitas($noticias, $visitas);
        $this->abrirMolduraDoPainel([$manutencao, $seguranca, $recepcao, $financeiro, $noticias, $visitas]);
        // RN-95: quem entrou grava cargo e unidade em Minha conta; sem "Editar valor do campo", o Joomla descarta
        // os campos do perfil em silêncio (seção 15 do AGENTS.md). Vai no Público porque o Gerente, pai da
        // Administração, não descende de Registrado; visitante não tem perfil para editar.
        $this->permitir('com_users', ['core.edit.value'], self::GRUPO_PUBLICO);
    }

    /**
     * RF-80 (RN-203, RN-204): Notícias trata artigos, Conecta News e notícias enviadas (a tela pede core.create no
     * com_content), e escolhe imagens na mídia; Visitas e eventos trata só a agenda de visitas e eventos.
     */
    private function permitirNoticiasEVisitas(int $noticias, int $visitas): void
    {
        foreach ([$noticias, $visitas] as $grupo) {
            $this->permitir('root.1', ['core.login.admin'], $grupo);
        }
        $this->permitir('com_centro', ['core.manage'], $noticias);
        $this->permitir('com_content', [
            'core.manage',
            'core.create',
            'core.edit',
            'core.edit.own',
            'core.edit.state',
            'core.edit.value',
            'core.execute.transition',
        ], $noticias);
        $this->permitir('com_media', ['core.manage', 'core.create'], $noticias);
        $this->permitir('com_centro', ['core.manage', 'centro.visitas.gerir'], $visitas);
    }

    /**
     * Menu, título, barra de ferramentas e "Menu do usuário" do painel são do nível Special, que as equipes não têm.
     * Pô-las no Special abriria também os painéis de entrada (usuários conectados, artigos recentes): estes quatro
     * módulos passam a um nível próprio, Special mais as equipes. Módulo que a administração já mudou de nível fica
     * como está.
     *
     * @param list<int> $equipes
     */
    private function abrirMolduraDoPainel(array $equipes): void
    {
        $especial = $this->modelo('com_users', 'Level')->getTable();
        if (!$especial->load(self::NIVEL_ESPECIAL)) {
            throw new RuntimeException('Nível de acesso Special não encontrado.');
        }
        $grupos = array_map('intval', (array) json_decode((string) $especial->get('rules'), true));
        $nivel = $this->garantir($this->modelo('com_users', 'Level'), ['title' => 'Painel do Centro'], [
            'title' => 'Painel do Centro',
            'rules' => array_values(array_unique([...$grupos, ...$equipes])),
        ]);
        $consulta = $this->banco->getQuery(true)
            ->update($this->banco->quoteName('#__modules'))
            ->set('access = ' . $nivel)
            ->where('client_id = 1')
            ->where('access = ' . self::NIVEL_ESPECIAL)
            ->whereIn('module', ['mod_menu', 'mod_title', 'mod_toolbar', 'mod_user'], ParameterType::STRING);
        $this->banco->setQuery($consulta)->execute();
    }

    /** @param list<string> $acoes */
    private function permitir(string $ativoDoJoomla, array $acoes, int $grupo): void
    {
        $ativo = new Asset($this->banco);
        if (!$ativo->loadByName($ativoDoJoomla)) {
            return;
        }
        $regras = new Rules($ativo->rules);
        foreach ($acoes as $acao) {
            $regras->mergeAction($acao, [$grupo => 1]);
        }
        $ativo->rules = (string) $regras;
        if (!$ativo->store()) {
            throw new RuntimeException("Falha ao gravar as permissões do {$ativoDoJoomla}.");
        }
    }
}
