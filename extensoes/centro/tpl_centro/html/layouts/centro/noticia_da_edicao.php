<?php

/**
 * Uma notícia na página da edição (RN-34, chamado 68). Em seção marcada nas opções do site: fotos (carrossel com
 * mais de uma), título, texto inteiro e botão. Nas demais: miniatura, título, resumo e "Ler a notícia".
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

/**
 * @var array{noticia: object, inteira: bool, extras: array{secao: int, fotos: list<array{foto: string,
 *     descricao: string}>, botaoTexto: string, botaoEndereco: string}} $displayData
 */

$noticia = $displayData['noticia'];
$extras = $displayData['extras'];
$fotos = Noticia::fotos($noticia, $extras['fotos']);
$titulo = htmlspecialchars((string) $noticia->title);
$link = htmlspecialchars(Noticia::link($noticia));
?>
<?php if ($displayData['inteira']) : ?>
    <div class="card mb-2 conecta__noticia">
        <?php echo LayoutHelper::render('centro.fotos_da_noticia', [
            'id' => 'fotos-' . (int) $noticia->id,
            'fotos' => $fotos,
        ]); ?>
        <div class="card-body">
            <h3 class="conecta__titulo"><?php echo $titulo; ?></h3>
            <div class="centro-noticia__texto">
                <?php echo HTMLHelper::_('content.prepare', $noticia->introtext . $noticia->fulltext); ?></div>
            <?php echo LayoutHelper::render('centro.botao_da_noticia', $extras); ?>
        </div>
    </div>
<?php else : ?>
    <?php $resumo = HTMLHelper::_('string.truncate', strip_tags((string) $noticia->introtext), 160, true, false); ?>
    <div class="card card-body mb-2 conecta__noticia">
        <div class="noticia__corpo p-0">
            <?php if ($fotos !== []) : ?>
                <img class="noticia__miniatura" width="72" height="72" loading="lazy"
                    src="<?php echo htmlspecialchars(HTMLHelper::_('cleanImageURL', $fotos[0]['foto'])->url); ?>"
                    alt="<?php echo htmlspecialchars($fotos[0]['descricao']); ?>">
            <?php endif; ?>
            <div>
                <h3 class="conecta__titulo"><?php echo $titulo; ?></h3>
                <p class="small mb-0"><?php echo htmlspecialchars(html_entity_decode($resumo)); ?></p>
            </div>
        </div>
        <a class="btn btn-outline-primary w-100 mt-2" href="<?php echo $link; ?>">
            <?php echo Text::_('TPL_CENTRO_EDICAO_LER'); ?>
            <span class="visually-hidden">: <?php echo $titulo; ?></span></a>
    </div>
<?php endif; ?>
