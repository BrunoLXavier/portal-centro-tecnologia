<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Document\Document;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/**
 * Um cartão por documento (RN-161, chamado 115): o campo de arquivo, com nome, ajuda e modelo, vai numa caixa com
 * filete azul. O arquivos-site.js completa o cartão com a área de escolher ou arrastar, a lista dos arquivos com
 * Tirar e o estado; sem script, fica o campo nativo dentro da caixa.
 */
final class CartaoDeArquivo
{
    private const TEXTOS = ['ESCOLHER', 'ARRASTE', 'TIRAR', 'OBRIGATORIO', 'UM', 'VARIOS', 'MAXIMO', 'GRANDE'];

    /**
     * @param string $conteudo rótulo, faixa do modelo, campo de arquivo, ajuda e erro, nessa ordem
     * @param ?int $arquivos o máximo de arquivos do campo, para recusar na hora; nulo, só o servidor confere
     * @param ?int $megabytes o tamanho máximo de cada arquivo, também só para recusar na hora
     */
    public static function envolver(string $conteudo, ?int $arquivos = null, ?int $megabytes = null): string
    {
        return '<div class="control-group cartao-arquivo" data-cartao-arquivo'
            . ($arquivos === null ? '' : ' data-maximo="' . $arquivos . '"')
            . ($megabytes === null ? '' : ' data-megabytes="' . $megabytes . '"') . '>' . $conteudo . '</div>';
    }

    public static function usar(Document $documento): void
    {
        $documento->getWebAssetManager()->useScript('com_centro.arquivos-site');
        foreach (self::TEXTOS as $chave) {
            Text::script('COM_CENTRO_SITE_ARQUIVOS_' . $chave);
        }
    }
}
