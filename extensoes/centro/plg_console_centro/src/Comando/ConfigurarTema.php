<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\Component\Templates\Administrator\Model\StyleModel;
use RuntimeException;

\defined('_JEXEC') or die;

/** Parte do centro:configurar das tarefas 7 e 9: temas do site e do painel e o item "Entrar" (tela 6). */
trait ConfigurarTema
{
    /** tpl_centro no site; atum_centro, o Atum com as colunas da tela 23, no painel. */
    private function definirTemaPadrao(): void
    {
        $estilos = $this->modelo('com_templates', 'Style');
        if (!$estilos instanceof StyleModel) {
            throw new RuntimeException('Modelo de estilos de tema não encontrado.');
        }
        foreach ([['centro', 0], ['atum_centro', 1]] as [$tema, $cliente]) {
            $tabela = $estilos->getTable();
            if (!$tabela->load(['template' => $tema, 'client_id' => $cliente])) {
                throw new RuntimeException("Estilo do tema {$tema} não encontrado; instale o pkg_centro antes.");
            }
            if ((string) $tabela->get('home') !== '1' && !$estilos->setHome((int) $tabela->get('id'))) {
                throw new RuntimeException('Falha ao definir o tema padrão: ' . $estilos->getError());
            }
        }
    }

    /** Depois de entrar, o contribuidor cai em "Meus envios", onde acompanha pautas e visitas (RF-50). */
    private function criarItemEntrar(): void
    {
        $itens = $this->modelo('com_menus', 'Item');
        $meusEnvios = $itens->getTable();
        $meusEnvios->load(['menutype' => self::MENU_DO_SITE, 'alias' => 'meus-envios', 'client_id' => 0]);
        $link = 'index.php?option=com_users&view=login';
        $this->garantir($itens, ['menutype' => self::MENU_DO_SITE, 'link' => $link, 'client_id' => 0], [
            'menutype' => self::MENU_DO_SITE,
            'title' => 'Entrar',
            'alias' => 'entrar',
            'link' => $link,
            'type' => 'component',
            'component_id' => (int) $this->extensao(['type' => 'component', 'element' => 'com_users'])->extension_id,
            'published' => 1,
            'parent_id' => 1,
            'access' => self::ACESSO_PUBLICO,
            'language' => '*',
            'client_id' => 0,
            'browserNav' => 0,
            'home' => 0,
            'menuordering' => 0,
            'params' => ['login_redirect_menuitem' => (int) $meusEnvios->get('id'), 'logout_redirect_menuitem' => ''],
        ]);
    }
}
