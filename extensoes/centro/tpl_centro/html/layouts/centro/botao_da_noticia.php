<?php

/**
 * Botão opcional no fim da notícia (RN-44, chamado 68): só aparece com texto e endereço http(s).
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var array{botaoTexto: string, botaoEndereco: string} $displayData */

$texto = $displayData['botaoTexto'];
$endereco = $displayData['botaoEndereco'];
if ($texto === '' || !preg_match('#^https?://#i', $endereco)) {
    return;
}
?>
<a class="btn btn-primary w-100 mt-2 centro-noticia__botao" href="<?php echo htmlspecialchars($endereco); ?>"
    target="_blank" rel="noopener"><?php echo htmlspecialchars($texto); ?></a>
