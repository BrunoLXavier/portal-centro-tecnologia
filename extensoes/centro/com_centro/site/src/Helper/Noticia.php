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
     * Blocos de notícias da página inicial (RN-33, resposta 2D): sem as notícias de edições já publicadas da Conecta
     * News. Quando alguma sai, refaz a consulta do próprio módulo excluindo essas, para manter a quantidade.
     *
     * @param list<object> $itens
     * @return list<object>
     */
    public static function semAsDeEdicoesPublicadas(array $itens, Registry $params): array
    {
        $daRevista = CentroComponent::instancia()->edicoes()->noticiasDeEdicoesPublicadas();
        $ids = array_map(static fn (object $item): int => (int) $item->id, $itens);
        $aplicacao = Factory::getApplication();
        if (array_intersect($ids, $daRevista) === [] || !$aplicacao instanceof SiteApplication) {
            return $itens;
        }
        $semElas = clone $params;
        $semElas->set('ex_or_include_articles', 0);
        $semElas->set('excluded_articles', array_map(static fn (int $id): array => ['id' => $id], $daRevista));
        $modulo = $aplicacao->bootModule('mod_articles', 'site');
        if (!$modulo instanceof HelperFactoryInterface) {
            return $itens;
        }

        // O mesmo ArticlesHelper do módulo, para repetir a consulta com as mesmas opções.
        $consultar = [$modulo->getHelper('ArticlesHelper'), 'getArticles'];
        $novos = is_callable($consultar) ? $consultar($semElas, $aplicacao) : null;

        return is_array($novos) ? array_values($novos) : $itens;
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
