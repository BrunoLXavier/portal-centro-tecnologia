<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Application\CMSApplication;

\defined('_JEXEC') or die;

/**
 * Seletor "Colunas" do Joomla numa lista do painel, abrindo da primeira vez sem as colunas pouco usadas (RN-171,
 * chamados 118 e 120). As colunas marcadas com data-centro-oculta no cabeçalho ficam escondidas até a pessoa
 * escolher outra coisa no seletor; a escolha fica no navegador, como no Joomla.
 */
final class ColunasDaTabela
{
    /** Liga o seletor na página; chame antes de desenhar a tabela. */
    public static function usar(): void
    {
        $aplicacao = Factory::getApplication();
        if ($aplicacao instanceof CMSApplication) {
            $aplicacao->getDocument()->getWebAssetManager()->useScript('table.columns');
        }
    }

    /**
     * Script que vai logo depois da tabela: roda enquanto a página se lê, antes do seletor do Joomla, que lê a
     * escolha guardada.
     */
    public static function padrao(string $idDaTabela): string
    {
        $endereco = HTMLHelper::_('script', 'com_centro/colunas-padrao.js', ['relative' => true, 'pathOnly' => true]);

        return '<script src="' . htmlspecialchars((string) $endereco, ENT_QUOTES) . '" data-tabela="'
            . htmlspecialchars($idDaTabela, ENT_QUOTES) . '"></script>';
    }
}
