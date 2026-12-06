<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\EnviarNoticia;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedidoAdministrativo;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirAcesso;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirEvento;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\PedirVisita;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\Catalogos\SolicitarManutencao;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/**
 * RN-126 e RN-127: um cartão por formulário, com o título e a "Descrição no cartão" configurados (RN-121), na página
 * Pedidos e no bloco Participe da página inicial.
 */
final class CartoesDosPedidos
{
    /** @var array<string, array{0: string, 1: string, 2: string}> formulário: view, título e descrição de hoje */
    private const FORMULARIOS = [
        PedirVisita::CHAVE => ['pedido', 'COM_CENTRO_PEDIDO_TITULO', 'COM_CENTRO_CARTAO_VISITA'],
        PedirEvento::CHAVE => ['evento', 'COM_CENTRO_EVENTO_TITULO', 'COM_CENTRO_CARTAO_EVENTO'],
        SolicitarManutencao::CHAVE => [
            'manutencao',
            'COM_CENTRO_SITE_MANUTENCAO_TITULO',
            'COM_CENTRO_CARTAO_MANUTENCAO',
        ],
        PedirAcesso::CHAVE => ['acesso', 'COM_CENTRO_SITE_ACESSO_TITULO', 'COM_CENTRO_CARTAO_ACESSO'],
        PedidoAdministrativo::CHAVE => [
            'administrativo',
            'COM_CENTRO_SITE_ADM_TITULO',
            'COM_CENTRO_CARTAO_ADMINISTRATIVO',
        ],
        EnviarNoticia::CHAVE => ['noticia', 'COM_CENTRO_NOTICIA_TITULO', 'COM_CENTRO_CARTAO_NOTICIA'],
    ];

    /**
     * A grade dos seis cartões; fora do com_centro (o Participe é do tema), carrega antes os textos do site. A página
     * Pedidos traz também o cartão "Modelos de documentos" (RN-160).
     */
    public static function html(bool $comModelos = false): string
    {
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $html = '';
        foreach (self::FORMULARIOS as $formulario => [$view, $titulo, $descricao]) {
            $textos = TextoConfigurado::de($formulario);
            $html .= '<a class="pedidos__cartao" href="' . Route::_('index.php?option=com_centro&view=' . $view) . '">'
                . '<b>' . $textos->linha('titulo', htmlspecialchars(Text::_($titulo))) . '</b>'
                . '<span>' . $textos->linha('descricao_cartao', htmlspecialchars(Text::_($descricao))) . '</span></a>';
        }

        if ($comModelos) {
            $html .= '<a class="pedidos__cartao" href="' . Route::_('index.php?option=com_centro&view=modelos') . '">'
                . '<b>' . Text::_('COM_CENTRO_SITE_MODELOS_TITULO') . '</b>'
                . '<span>' . Text::_('COM_CENTRO_CARTAO_MODELOS') . '</span></a>';
        }

        return '<div class="pedidos">' . $html . '</div>';
    }
}
