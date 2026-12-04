<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Dados de um artigo do Joomla para o layout centro.noticia_item do tema (listas de notícias). */
final class Noticia
{
    /** @return array{titulo: string, link: string, meta: string, imagem: string, alt: string, destaque: bool} */
    public static function paraLista(object $item, bool $destaque = false): array
    {
        $imagens = new Registry($item->images ?? '{}');
        $slug = $item->slug ?? ($item->id . ':' . $item->alias);

        return [
            'titulo' => (string) $item->title,
            'link' => Route::_(RouteHelper::getArticleRoute($slug, $item->catid, $item->language)),
            'meta' => $item->category_title . ', ' . Formato::dataCurta((string) $item->publish_up),
            'imagem' => (string) $imagens->get('image_intro', ''),
            'alt' => (string) $imagens->get('image_intro_alt', ''),
            'destaque' => $destaque,
        ];
    }
}
