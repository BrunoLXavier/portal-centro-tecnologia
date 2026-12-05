<?php

/**
 * Bloco Unidade (6.4, RN-40, RN-142): valor e rótulo do artigo fixo, sem fonte (chamado 32). Título, frase e âncora
 * vêm do estilo "bloco" do tema (RN-150).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Blocos;

\defined('_JEXEC') or die;

/** @var list<object> $list */

$artigo = array_values($list ?? [])[0] ?? null;
$linhas = $artigo === null ? [] : Blocos::linhas($artigo, 'numeros');
?>
<?php if ($linhas !== []) : ?>
    <div class="numeros">
        <?php foreach ($linhas as $linha) : ?>
            <div class="card numero">
                <div class="numero__valor"><?php echo htmlspecialchars($linha['numero-valor'] ?? ''); ?></div>
                <div class="small"><?php echo htmlspecialchars($linha['numero-rotulo'] ?? ''); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
