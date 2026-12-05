<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Language\Text;
use Joomla\CMS\WebAsset\WebAssetManager;

\defined('_JEXEC') or die;

/** Liga o script comum dos formulários do site (índice e blocos numerados, RN-132) e os textos que ele usa. O
 * formulário com `data-indice` ganha o índice. */
final class FormularioDoSite
{
    public static function usar(WebAssetManager $recursos): void
    {
        $recursos->useScript('com_centro.formulario-site');
        foreach (['INDICE', 'INDICE_DE', 'INDICE_ABRIR', 'INDICE_COMPLETO', 'INDICE_ERRO'] as $chave) {
            Text::script('COM_CENTRO_SITE_' . $chave);
        }
    }
}
