<?php

/**
 * Favicon do painel nas opções do estilo (pedido do Bruno, 04/12/2026): troca os ícones do Joomla pelo arquivo
 * escolhido. Roda depois do arquivo do Atum, antes de o Joomla montar o cabeçalho; sem arquivo, nada muda.
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

$favicon = (string) $this->params->get('favicon', '');
if ($favicon !== '') {
    foreach ($this->_links as $endereco => $ligacao) {
        if (str_contains((string) ($ligacao['relation'] ?? ''), 'icon')) {
            unset($this->_links[$endereco]);
        }
    }
    // O caminho da mídia é relativo à raiz do site, não ao /administrator.
    $endereco = HTMLHelper::_('cleanImageURL', $favicon)->url;
    $this->addHeadLink(Uri::root(true) . '/' . ltrim($endereco, '/'), 'icon', 'rel');
}
