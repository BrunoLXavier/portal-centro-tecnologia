<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Formularios\Marcadores;
use Firjan\Component\Centro\Administrator\Dominio\Formularios\TextoDoCatalogo;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** O padrão de um texto do catálogo: o texto de idioma de hoje, com %d e %s trocados pelos marcadores (RN-122). */
final class PadraoDoTexto
{
    public static function de(TextoDoCatalogo $texto): string
    {
        return $texto->chaveDeIdioma === null
            ? ''
            : Marcadores::noPadrao(Text::_($texto->chaveDeIdioma), $texto->marcadores);
    }
}
