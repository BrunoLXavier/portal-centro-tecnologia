<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Language\Text;
use Joomla\CMS\WebAsset\WebAssetManager;

\defined('_JEXEC') or die;

/**
 * Liga os scripts comuns dos formulários do site e os textos que eles usam: o formulário com `data-indice` ganha
 * blocos numerados e índice (RN-132); o com `data-resumo`, o resumo antes de enviar (RN-133). */
final class FormularioDoSite
{
    public static function usar(WebAssetManager $recursos): void
    {
        $recursos->useScript('com_centro.formulario-site')->useScript('com_centro.formulario-resumo');
        $chaves = ['INDICE', 'INDICE_DE', 'INDICE_ABRIR', 'INDICE_COMPLETO', 'INDICE_ERRO', 'RESUMO_TITULO',
            'RESUMO_AINDA', 'RESUMO_REVISAR', 'RESUMO_VOLTAR', 'RESUMO_CORRIGIR', 'RESUMO_SIM'];
        foreach ($chaves as $chave) {
            Text::script('COM_CENTRO_SITE_' . $chave);
        }
    }
}
