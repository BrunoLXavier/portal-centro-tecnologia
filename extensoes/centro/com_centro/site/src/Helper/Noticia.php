<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\SiteApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\HelperFactoryInterface;
use Joomla\CMS\Router\Route;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** Dados de um artigo do Joomla para o layout centro.noticia_item do tema (listas de notícias). */
final class Noticia
{
    /** @return array{titulo: string, link: string, meta: string, imagem: string, alt: string, destaque: bool} */
    public static function paraLista(object $item, bool $destaque = false): array
    {
        $imagens = new Registry($item->images ?? '{}');

        return [
            'titulo' => (string) $item->title,
            'link' => self::link($item),
            'meta' => $item->category_title . ', ' . Formato::dataCurta((string) $item->publish_up),
            'imagem' => (string) $imagens->get('image_intro', ''),
            'alt' => (string) $imagens->get('image_intro_alt', ''),
            'destaque' => $destaque,
        ];
    }

    /**
     * A foto da notícia e as "Mais fotos", na ordem do carrossel (RN-44, chamado 68).
     *
     * @param list<array{foto: string, descricao: string}> $maisFotos
     * @return list<array{foto: string, descricao: string}>
     */
    public static function fotos(object $artigo, array $maisFotos): array
    {
        $imagens = new Registry($artigo->images ?? '{}');
        $foto = (string) $imagens->get('image_fulltext', '') ?: (string) $imagens->get('image_intro', '');
        $descricao = (string) $imagens->get('image_fulltext_alt', '') ?: (string) $imagens->get('image_intro_alt', '');

        return $foto === '' ? $maisFotos : [['foto' => $foto, 'descricao' => $descricao], ...$maisFotos];
    }

    public static function link(object $artigo): string
    {
        return Route::_(RouteHelper::getArticleRoute((int) $artigo->id, (int) $artigo->catid, $artigo->language));
    }

    /** "Enviar notícia", aberto também a quem não entrou (RF-40, RN-30). */
    public static function linkDeEnviarPauta(): string
    {
        return Route::_('index.php?option=com_centro&view=noticia');
    }

    /**
     * Categorias que a pauta pode sugerir: as da árvore Notícias, sem a raiz nem "Uncategorized" (chamado 25).
     *
     * @return list<object{id: int, title: string, level: int, description: string}>
     */
    public static function categoriasDaPauta(): array
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select(['id', 'title', 'level', 'description'])
            ->from($banco->quoteName('#__categories'))
            ->where("extension = 'com_content' AND published = 1 AND path LIKE 'noticias/%'")
            ->order('lft');

        return array_values($banco->setQuery($consulta)->loadObjectList());
    }

    /** "Todas as notícias" (tela 2): a lista da categoria Notícias, com a âncora opcional. */
    public static function linkDeTodas(string $ancora = ''): string
    {
        return self::linkDaCategoria('noticias') . ($ancora === '' ? '' : '#' . $ancora);
    }

    /** As edições da Conecta News, pelo botão da página inicial (RN-33). */
    public static function linkDaConecta(): string
    {
        return self::linkDaCategoria('conecta-news');
    }

    private static function linkDaCategoria(string $caminho): string
    {
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)
            ->select('id')
            ->from($banco->quoteName('#__categories'))
            ->where("extension = 'com_content'")
            ->where('path = :caminho')
            ->bind(':caminho', $caminho);

        return Route::_(RouteHelper::getCategoryRoute((int) $banco->setQuery($consulta)->loadResult()));
    }
}
