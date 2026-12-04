<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Extension;
use Joomla\Registry\Registry;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Permissões dos grupos Administração (6.8) e Manutenção (RF-15): no Joomla, o Gerente só administra os
 * componentes que lhe dão "Acessar a interface administrativa"; sem isto, a Administração recebe 403 na agenda de
 * visitas e nos achados. O com_achados recebe as permissões pelo nome, sem o Centro importar o componente
 * (ADR 0005); sem ele, fica de fora.
 */
trait ConfigurarPermissoes
{
    /** @var array<string, list<string>> */
    private static array $permissoesDaAdministracao = [
        'com_centro' => [
            'core.manage',
            'core.options',
            'centro.visitas.gerir',
            'centro.listas.gerir',
            'centro.manutencao.gerir',
        ],
        'com_achados' => ['core.manage', 'achados.gerir'],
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
