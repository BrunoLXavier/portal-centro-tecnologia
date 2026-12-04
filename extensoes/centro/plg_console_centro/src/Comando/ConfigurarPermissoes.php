<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Access\Rules;
use Joomla\CMS\Table\Asset;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * Permissões do grupo Administração (6.8): no Joomla, o Gerente só administra os componentes que lhe dão "Acessar
 * a interface administrativa"; sem isto, a Administração recebe 403 na agenda de visitas e nos achados. O
 * com_achados recebe as permissões pelo nome, sem o Centro importar o componente (ADR 0005); sem ele, fica de fora.
 */
trait ConfigurarPermissoes
{
    /** @var array<string, list<string>> */
    private static array $permissoesDaAdministracao = [
        'com_centro' => ['core.manage', 'core.options', 'centro.visitas.gerir', 'centro.listas.gerir'],
        'com_achados' => ['core.manage', 'achados.gerir'],
    ];

    private function configurarPermissoes(): void
    {
        $administracao = $this->grupo('Administração');
        foreach (self::$permissoesDaAdministracao as $componente => $acoes) {
            $ativo = new Asset($this->banco);
            if (!$ativo->loadByName($componente)) {
                continue;
            }
            $regras = new Rules($ativo->rules);
            foreach ($acoes as $acao) {
                $regras->mergeAction($acao, [$administracao => 1]);
            }
            $ativo->rules = (string) $regras;
            if (!$ativo->store()) {
                throw new RuntimeException("Falha ao gravar as permissões do {$componente}.");
            }
        }
    }
}
