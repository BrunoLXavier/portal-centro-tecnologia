<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\CampoComModelo;
use Firjan\Component\Centro\Administrator\Aplicacao\Modelos\OrigemPossivel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Os nomes que o painel mostra para o campo de um modelo e para a origem de um marcador (RF-74). */
final class NomesDosModelos
{
    /** Os rótulos dos formulários estão no idioma do site. */
    public static function carregarIdioma(): void
    {
        Factory::getApplication()->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
    }

    /** "Pedido administrativo › Abertura de SC › Ficha do produto"; o bloco só no administrativo, onde há tipos. */
    public static function campo(CampoComModelo $campo): string
    {
        $partes = [Text::_($campo->rotuloDoFormulario)];
        if ($campo->formulario === 'administrativo') {
            $partes[] = Text::_($campo->rotuloDoBloco);
        }
        $partes[] = Text::_($campo->rotuloDoCampo);

        return implode(' › ', $partes);
    }

    public static function origem(OrigemPossivel $origem): string
    {
        $grupo = $origem->doSolicitante() ? 'SOLICITANTE' : 'FORMULARIO';

        return Text::_('COM_CENTRO_MODELO_ORIGEM_' . $grupo) . ' › ' . Text::_($origem->rotulo);
    }
}
