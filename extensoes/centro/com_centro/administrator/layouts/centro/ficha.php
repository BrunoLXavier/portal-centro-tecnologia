<?php

/**
 * Ficha de pedido em duas colunas (RN-168): à esquerda, os dados em grupos com título; à direita, parada, a decisão e
 * a linha do tempo. Abaixo de 1.100 px, a coluna da direita vai para cima (RN-172).
 *
 * @var array{
 *     grupos: list<array{string, list<array{string, string}>}>,
 *     decisao: string,
 *     tempo: list<array{string, string}>
 * } $displayData os grupos (título e linhas de rótulo e valor, já em HTML), a decisão em HTML e a linha do tempo
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

?>
<div class="centro-duas centro-ficha">
    <div class="centro-ficha__dados">
        <?php foreach ($displayData['grupos'] as [$titulo, $linhas]) : ?>
            <?php if ($linhas === []) {
                continue;
            } ?>
        <section class="card centro-grupo">
            <h2 class="centro-grupo__titulo"><?php echo $titulo; ?></h2>
            <dl class="centro-grupo__dados">
                <?php foreach ($linhas as [$rotulo, $valor]) : ?>
                    <dt><?php echo $rotulo; ?></dt>
                    <dd><?php echo $valor === '' ? '—' : $valor; ?></dd>
                <?php endforeach; ?>
            </dl>
        </section>
        <?php endforeach; ?>
    </div>
    <aside class="card centro-decisao">
        <div class="card-body">
            <?php echo $displayData['decisao']; ?>
            <?php if ($displayData['tempo'] !== []) : ?>
                <h2 class="centro-grupo__titulo"><?php echo Text::_('COM_CENTRO_LINHA_DO_TEMPO'); ?></h2>
                <?php echo LayoutHelper::render('centro.linha-do-tempo', $displayData['tempo'], __DIR__ . '/..'); ?>
            <?php endif; ?>
        </div>
    </aside>
</div>
