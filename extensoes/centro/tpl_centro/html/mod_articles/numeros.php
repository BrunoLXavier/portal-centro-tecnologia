<?php

/** Bloco Unidade (6.4, RN-40, RN-142): valor e rótulo do artigo fixo, sem fonte (chamado 32). */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Blocos;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var list<object> $list */

$artigo = array_values($list ?? [])[0] ?? null;
$linhas = $artigo === null ? [] : Blocos::linhas($artigo, 'numeros');
?>
<?php if ($linhas !== []) : ?>
    <section class="bloco-numeros" id="unidade">
        <h2><?php echo Text::_('TPL_CENTRO_NUMEROS_TITULO'); ?></h2>
        <p class="bloco-frase"><?php echo Text::_('TPL_CENTRO_NUMEROS_FRASE'); ?></p>
        <div class="numeros">
            <?php foreach ($linhas as $linha) : ?>
                <div class="card numero">
                    <div class="numero__valor"><?php echo htmlspecialchars($linha['numero-valor'] ?? ''); ?></div>
                    <div class="small"><?php echo htmlspecialchars($linha['numero-rotulo'] ?? ''); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
