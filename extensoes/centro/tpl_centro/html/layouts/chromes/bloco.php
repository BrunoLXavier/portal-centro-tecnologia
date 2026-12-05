<?php

/**
 * Estilo "bloco" dos módulos da posição "inicio" (ADR 0010, RN-150): com o título à mostra, abre o bloco com a
 * âncora do menu, o título do módulo e a frase da Nota; o losango de novidade vale na agenda e nas notícias
 * (RN-46). Com o título oculto, o conteúdo continua o bloco de cima. Módulo sem conteúdo não aparece.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\BlocosDaInicial;

\defined('_JEXEC') or die;

/** @var array{module: \stdClass} $displayData */

$module = $displayData['module'];
$conteudo = (string) $module->content;
if (trim($conteudo) === '') {
    return;
}
$bloco = (int) $module->showtitle === 1 ? BlocosDaInicial::doModulo((int) $module->id) : null;
if ($bloco === null) {
    echo $conteudo;
    return;
}
?>
<section class="<?php echo trim('bloco ' . $bloco['classe']); ?>"
    id="<?php echo htmlspecialchars($bloco['ancora']); ?>">
    <h2<?php echo $bloco['novidade'] ? ' data-novidade' : ''; ?>><?php echo htmlspecialchars($bloco['titulo']); ?></h2>
    <?php if ($bloco['nota'] !== '') : ?>
        <p class="bloco-frase"><?php echo htmlspecialchars($bloco['nota']); ?></p>
    <?php endif; ?>
    <?php echo $conteudo; ?>
</section>
