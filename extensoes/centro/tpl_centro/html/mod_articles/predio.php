<?php

/** Bloco "Quem está no prédio" (6.5): nome, tipo de unidade e competências de cada unidade. */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Blocos;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var list<object> $list */

$artigo = array_values($list ?? [])[0] ?? null;
$linhas = $artigo === null ? [] : Blocos::linhas($artigo, 'unidades');
?>
<?php if ($linhas !== []) : ?>
    <section class="bloco-predio">
        <h2><?php echo Text::_('TPL_CENTRO_PREDIO_TITULO'); ?></h2>
        <?php foreach ($linhas as $linha) : ?>
            <div class="card card-body mb-2">
                <div class="fw-medium"><?php echo htmlspecialchars($linha['unidade-nome'] ?? ''); ?></div>
                <div class="small"><?php echo htmlspecialchars(implode('. ', array_filter([
                    $linha['unidade-tipo'] ?? '',
                    $linha['unidade-competencias'] ?? '',
                ]))); ?></div>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
