<?php

declare(strict_types=1);

namespace Firjan\Plugin\Console\Centro\Comando;

use Joomla\CMS\Language\LanguageHelper;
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

    /**
     * Entrada do painel (pedido do Bruno, 04/12/2026): sem o bloco "Precisa de ajuda?" e com o título
     * "Acesso ao Administrador", por substituição de texto do idioma, que vale também depois de atualizar o Joomla.
     */
    private function prepararEntradaDoPainel(): void
    {
        $modulo = $this->modelo('com_modules', 'Module')->getTable();
        $achou = $modulo->load(['module' => 'mod_loginsupport', 'client_id' => 1]);
        if ($achou && (int) $modulo->get('published') !== 0) {
            $modulo->set('published', 0);
            $modulo->store();
        }
        $arquivo = JPATH_ADMINISTRATOR . '/language/overrides/pt-BR.override.ini';
        $textos = is_file($arquivo) ? LanguageHelper::parseIniFile($arquivo) : [];
        $textos['TPL_ATUM_BACKEND_LOGIN'] = 'Acesso ao Administrador';
        if (!LanguageHelper::saveToIniFile($arquivo, $textos)) {
            throw new RuntimeException('Falha ao gravar a substituição de texto do painel.');
        }
    }

    /** Depois de entrar, pela senha ou pela conta da Firjan, a pessoa cai em "Minha conta" (RF-77). */
    private function criarItemEntrar(): void
    {
        // Achado 108: sem item próprio, "Minha conta" e "Editar minha conta" herdavam o título do Início.
        $minhaConta = $this->criarItemDeConta(
            'Minha conta',
            'minha-conta',
            'profile',
            ['menu_show' => 0],
            self::ACESSO_REGISTRADOS
        );
        $this->criarItemDeConta('Entrar', 'entrar', 'login', [
            'login_redirect_menuitem' => $minhaConta,
            'logout_redirect_menuitem' => '',
        ]);
    }

    /** @param array<string, mixed> $parametros */
    private function criarItemDeConta(
        string $titulo,
        string $alias,
        string $tela,
        array $parametros,
        int $acesso = self::ACESSO_PUBLICO
    ): int {
        $itens = $this->modelo('com_menus', 'Item');
        $link = 'index.php?option=com_users&view=' . $tela;
        return $this->garantir($itens, ['menutype' => self::MENU_DO_SITE, 'link' => $link, 'client_id' => 0], [
            'menutype' => self::MENU_DO_SITE,
            'title' => $titulo,
            'alias' => $alias,
            'link' => $link,
            'type' => 'component',
            'component_id' => (int) $this->extensao(['type' => 'component', 'element' => 'com_users'])->extension_id,
            'published' => 1,
            'parent_id' => 1,
            'access' => $acesso,
            'language' => '*',
            'client_id' => 0,
            'browserNav' => 0,
            'home' => 0,
            'menuordering' => 0,
            'params' => $parametros,
        ]);
    }
}
