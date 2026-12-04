<?php

/**
 * Tela 20: página não encontrada, com caminhos para a agenda, as notícias e as edições.
 * "Relatar achado", só para quem entrou, chega com o componente de achados (tarefa 12b).
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\ErrorDocument $this */

$codigo = (int) $this->error->getCode();
$naoEncontrada = $codigo === 404;
$categoria = static function (string $caminho): string {
    $banco = Factory::getContainer()->get(DatabaseInterface::class);
    $consulta = $banco->getQuery(true)
        ->select($banco->quoteName('id'))
        ->from($banco->quoteName('#__categories'))
        ->where($banco->quoteName('extension') . ' = ' . $banco->quote('com_content'))
        ->where($banco->quoteName('path') . ' = :caminho')
        ->bind(':caminho', $caminho);
    $id = (int) $banco->setQuery($consulta)->loadResult();

    return $id > 0 ? Route::_(RouteHelper::getCategoryRoute($id)) : Uri::root();
};
$caminhos = $naoEncontrada ? [
    'TPL_CENTRO_AGENDA' => Uri::root(),
    'TPL_CENTRO_NOTICIAS' => $categoria('noticias'),
    'TPL_CENTRO_EDICOES' => $categoria('conecta-news'),
] : [];
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$this->getWebAssetManager()->useStyle('template.centro')->useScript('template.centro.ourela');
$this->setTitle(Text::_($naoEncontrada ? 'TPL_CENTRO_404_TITULO' : 'TPL_CENTRO_ERRO_TITULO'));
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>">
<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>
<body class="pagina-interna">
    <?php echo LayoutHelper::render('centro.barra'); ?>
    <main class="leitura" id="conteudo">
        <div class="leitura__coluna" data-ourela>
            <?php if ($naoEncontrada) : ?>
                <h1><?php echo Text::_('TPL_CENTRO_404_TITULO'); ?></h1>
                <p><?php echo Text::_('TPL_CENTRO_404_INTRO'); ?></p>
                <h2><?php echo Text::_('TPL_CENTRO_POR_ONDE'); ?></h2>
                <?php foreach ($caminhos as $texto => $endereco) : ?>
                    <div class="card card-body mb-2">
                        <a href="<?php echo htmlspecialchars($endereco); ?>"><?php echo Text::_($texto); ?></a>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <h1><?php echo Text::_('TPL_CENTRO_ERRO_TITULO'); ?></h1>
                <p><?php echo Text::sprintf('TPL_CENTRO_ERRO_INTRO', $codigo); ?></p>
            <?php endif; ?>
            <div class="mt-3">
                <a class="btn btn-primary" href="<?php echo Uri::root(); ?>">
                    <?php echo Text::_('TPL_CENTRO_VOLTAR_INICIO'); ?></a>
            </div>
        </div>
    </main>
</body>
</html>
