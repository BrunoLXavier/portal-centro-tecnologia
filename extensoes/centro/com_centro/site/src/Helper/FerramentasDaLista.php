<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Busca, "Ver mais" e aviso de lista vazia das listas de "Minha área" (RF-53), no mesmo HTML em todas elas. */
final class FerramentasDaLista
{
    /** @param string $limpar endereço da página sem a busca */
    public static function busca(ListaDaTela $lista, string $dica, string $limpar): string
    {
        $ocultos = '';
        foreach ($lista->outrosParametros() as $chave => $valor) {
            $ocultos .= '<input type="hidden" name="' . htmlspecialchars($chave) . '" value="'
                . htmlspecialchars($valor) . '">';
        }
        $semBusca = $lista->busca === '' ? '' : '<a class="busca__limpar" href="' . htmlspecialchars($limpar) . '">'
            . Text::_('COM_CENTRO_BUSCA_LIMPAR') . '</a>';

        return '<form class="busca" method="get" action="#' . $lista->nome . '" role="search">' . $ocultos
            . '<input class="form-control" type="search" name="' . $lista->campoDaBusca() . '" value="'
            . htmlspecialchars($lista->busca) . '" placeholder="' . Text::_($dica) . '" aria-label="'
            . Text::_($dica) . '"><button class="btn btn-primary" type="submit">' . Text::_('COM_CENTRO_BUSCA_BOTAO')
            . '</button></form>' . $semBusca;
    }

    public static function verMais(ListaDaTela $lista): string
    {
        return $lista->temMais ? '<a class="btn btn-outline-primary w-100 mb-3" href="'
            . htmlspecialchars($lista->enderecoDeVerMais()) . '">' . Text::_('COM_CENTRO_VER_MAIS') . '</a>' : '';
    }

    public static function vazio(ListaDaTela $lista, string $semNada): string
    {
        return $lista->busca === '' ? Text::_($semNada) : Text::_('COM_CENTRO_BUSCA_NADA');
    }
}
