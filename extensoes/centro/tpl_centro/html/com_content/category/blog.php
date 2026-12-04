<?php

/**
 * As subcategorias de Notícias (Comunicados, Reconhecimentos…) não têm item de menu próprio, e o Joomla as abre
 * no leiaute "blog" das opções de artigos. Para elas e para a Conecta News, vale a lista do tema (default.php),
 * com o mesmo estilo de "Todas as notícias" (achado 81). Nas demais categorias, o blog nativo.
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Category\HtmlView $this */

$caminho = (string) $this->category->path;
if ($caminho === 'noticias' || $caminho === 'conecta-news' || str_starts_with($caminho, 'noticias/')) {
    $this->setLayout('default');
    echo $this->loadTemplate(null);

    return;
}
require JPATH_SITE . '/components/com_content/tmpl/category/blog.php';
