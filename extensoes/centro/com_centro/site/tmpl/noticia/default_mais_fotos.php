<?php

/**
 * "Mais fotos" em "Enviar notícia" (RN-44, chamado 68): até 10 linhas, cada uma com a foto e a descrição.
 * "+ Incluir foto" acrescenta uma linha. Depois de um envio que não passou, voltam as descrições, não os arquivos.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\FotosDoEnvio;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Noticia\HtmlView $this */

$descricoes = is_array($this->dados['mais_fotos_descricao'] ?? null) ? $this->dados['mais_fotos_descricao'] : [];
$descricoes = array_slice(array_values($descricoes), 0, FotosDoEnvio::LIMITE_DE_MAIS_FOTOS);
$linha = function (int $numero, string $descricao): string {
    $rotulo = $this->escape(Text::sprintf('COM_CENTRO_NOTICIA_DESCRICAO_N', $numero));

    return '<div class="mais-fotos__linha">'
        . '<input class="form-control" type="file" name="jform[mais_fotos][]" accept="image/jpeg,image/png,image/webp"'
        . ' aria-label="' . $this->escape(Text::sprintf('COM_CENTRO_NOTICIA_FOTO_N', $numero)) . '">'
        . '<input class="form-control" type="text" name="jform[mais_fotos_descricao][]" maxlength="150" value="'
        . $this->escape($descricao) . '" placeholder="' . $rotulo . '" aria-label="' . $rotulo . '">'
        . '<button type="button" class="btn btn-link mais-fotos__tirar" data-mais-fotos-tirar>'
        . Text::_('COM_CENTRO_NOTICIA_TIRAR_FOTO') . '</button></div>';
};
$erro = $this->erros['mais_fotos'] ?? '';
?>
<fieldset class="mais-fotos" id="jform_mais_fotos" data-limite="<?php echo FotosDoEnvio::LIMITE_DE_MAIS_FOTOS; ?>">
    <legend><?php echo Text::_('COM_CENTRO_NOTICIA_MAIS_FOTOS'); ?></legend>
    <div class="form-text mt-0 mb-2"><?php echo Text::_('COM_CENTRO_NOTICIA_MAIS_FOTOS_DICA'); ?></div>
    <div data-mais-fotos-linhas>
        <?php foreach ($descricoes as $posicao => $descricao) : ?>
            <?php echo $linha($posicao + 1, is_scalar($descricao) ? (string) $descricao : ''); ?>
        <?php endforeach; ?>
    </div>
    <template data-mais-fotos-modelo><?php echo $linha(0, ''); ?></template>
    <button type="button" class="btn btn-outline-primary w-100" data-mais-fotos-incluir>
        <?php echo Text::_('COM_CENTRO_NOTICIA_INCLUIR_FOTO'); ?></button>
    <?php if ($erro !== '') : ?>
        <div class="invalid-feedback d-block" id="erro-mais_fotos"><?php echo $this->escape($erro); ?></div>
    <?php endif; ?>
</fieldset>
<script>
(() => {
    const caixa = document.getElementById('jform_mais_fotos');
    const linhas = caixa.querySelector('[data-mais-fotos-linhas]');
    const incluir = caixa.querySelector('[data-mais-fotos-incluir]');
    const modelo = caixa.querySelector('[data-mais-fotos-modelo]');
    const limite = Number(caixa.dataset.limite);
    // Renumera os rótulos para o leitor de tela e esconde "+ Incluir foto" no limite.
    const ajustar = () => {
        [...linhas.children].forEach((linha, posicao) => linha.querySelectorAll('[aria-label]').forEach((campo) => {
            campo.setAttribute('aria-label', campo.getAttribute('aria-label').replace(/\d+/, posicao + 1));
            if (campo.placeholder) campo.placeholder = campo.getAttribute('aria-label');
        }));
        incluir.hidden = linhas.children.length >= limite;
    };
    incluir.addEventListener('click', () => {
        linhas.append(modelo.content.cloneNode(true));
        ajustar();
        linhas.lastElementChild.querySelector('input[type=file]').focus();
    });
    linhas.addEventListener('click', (evento) => {
        const tirar = evento.target.closest('[data-mais-fotos-tirar]');
        if (tirar) {
            tirar.closest('.mais-fotos__linha').remove();
            ajustar();
            incluir.focus();
        }
    });
    ajustar();
})();
</script>
