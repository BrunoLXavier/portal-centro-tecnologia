<?php

/** Bloco "A unidade em números" (6.4, RN-40): o subformulário do artigo fixo, na ordem do painel. */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Blocos;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var list<object> $list */

$artigo = array_values($list ?? [])[0] ?? null;
$linhas = $artigo === null ? [] : Blocos::linhas($artigo, 'numeros');
$fonte = static fn (array $linha): string => implode(', ', array_filter([
    $linha['numero-fonte'] ?? '',
    $linha['numero-data'] ?? '',
]));
$fontes = array_unique(array_filter(array_map($fonte, $linhas)));
?>
<?php if ($linhas !== []) : ?>
    <section class="bloco-numeros">
        <h2><?php echo Text::_('TPL_CENTRO_NUMEROS_TITULO'); ?></h2>
        <div class="numeros">
            <?php foreach ($linhas as $linha) : ?>
                <div class="card numero">
                    <div class="numero__valor"><?php echo htmlspecialchars($linha['numero-valor'] ?? ''); ?></div>
                    <div class="small"><?php echo htmlspecialchars($linha['numero-rotulo'] ?? ''); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($fontes !== []) : ?>
            <?php $texto = Text::sprintf('TPL_CENTRO_NUMEROS_FONTE', implode('; ', $fontes)); ?>
            <p class="small mt-2"><?php echo htmlspecialchars($texto); ?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>
