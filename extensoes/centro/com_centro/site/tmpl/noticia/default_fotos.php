<?php

/**
 * Fotos de "Enviar notícia" (RN-31, RN-44, achado 86): um campo só, até 10 linhas, cada uma com a foto, a
 * descrição e a própria autorização. A primeira é a capa. "+ Incluir foto" acrescenta uma linha. Depois de um
 * envio que não passou, voltam as descrições e as autorizações, não os arquivos.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\FotosDoEnvio;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Noticia\HtmlView $this */

$desenho = $this->desenho;
// Até 10 fotos, ou o número que a configuração deu (RN-118).
$limite = $desenho->limites('fotos')->arquivos ?? FotosDoEnvio::LIMITE;
$guardadas = static fn (mixed $lista): array => is_array($lista) ? array_values($lista) : [];
$descricoes = array_slice($guardadas($this->dados['fotos_descricao'] ?? null), 0, $limite);
$autorizacoes = $guardadas($this->dados['fotos_autorizacao'] ?? null);
$opcoes = ['' => 'COM_CENTRO_NOTICIA_MOSTRA_PESSOAS', 'sem-pessoas' => 'COM_CENTRO_FOTO_SEM_PESSOAS',
    'autorizada' => 'COM_CENTRO_FOTO_AUTORIZADA'];
$linha = function (int $numero, string $descricao, string $autorizacao) use ($opcoes): string {
    $rotulo = $this->escape(Text::sprintf('COM_CENTRO_NOTICIA_DESCRICAO_N', $numero));
    $escolhas = '';
    foreach ($opcoes as $valor => $chave) {
        $escolhas .= '<option value="' . $valor . '"' . ($valor === $autorizacao ? ' selected' : '') . '>'
            . Text::_($chave) . '</option>';
    }

    return '<div class="mais-fotos__linha"><span class="mais-fotos__capa">' . Text::_('COM_CENTRO_NOTICIA_CAPA')
        . '</span><input class="form-control" type="file" name="jform[fotos][]"'
        . ' accept="image/jpeg,image/png,image/webp"'
        . ' aria-label="' . $this->escape(Text::sprintf('COM_CENTRO_NOTICIA_FOTO_N', $numero)) . '">'
        . '<input class="form-control" type="text" name="jform[fotos_descricao][]" maxlength="150" value="'
        . $this->escape($descricao) . '" placeholder="' . $rotulo . '" aria-label="' . $rotulo . '">'
        . '<select class="form-select" name="jform[fotos_autorizacao][]" aria-label="'
        . $this->escape(Text::sprintf('COM_CENTRO_NOTICIA_AUTORIZACAO_N', $numero)) . '">' . $escolhas . '</select>'
        . '<button type="button" class="btn btn-link mais-fotos__tirar" data-mais-fotos-tirar>'
        . Text::_('COM_CENTRO_NOTICIA_TIRAR_FOTO') . '</button></div>';
};
$erro = $this->erros['fotos'] ?? '';
?>
<fieldset class="mais-fotos cartao-arquivo" id="jform_mais_fotos" data-limite="<?php echo (int) $limite; ?>">
    <legend><?php echo $desenho->rotulo('fotos', 'COM_CENTRO_NOTICIA_FOTOS')
        . ($desenho->obrigatorio('fotos', false) ? ' *' : ''); ?></legend>
    <div class="form-text mt-0 mb-2"><?php echo $desenho->ajuda('fotos', 'COM_CENTRO_NOTICIA_FOTOS_DICA'); ?></div>
    <div data-mais-fotos-linhas>
        <?php foreach ($descricoes as $posicao => $descricao) : ?>
            <?php echo $linha(
                $posicao + 1,
                is_scalar($descricao) ? (string) $descricao : '',
                is_scalar($autorizacoes[$posicao] ?? null) ? (string) $autorizacoes[$posicao] : ''
            ); ?>
        <?php endforeach; ?>
    </div>
    <template data-mais-fotos-modelo><?php echo $linha(0, '', ''); ?></template>
    <button type="button" class="btn btn-outline-primary w-100" data-mais-fotos-incluir>
        <?php echo Text::_('COM_CENTRO_NOTICIA_INCLUIR_FOTO'); ?></button>
    <?php if ($erro !== '') : ?>
        <div class="invalid-feedback d-block" id="erro-fotos"><?php echo $this->escape($erro); ?></div>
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
    // Começa com uma linha, para a foto de capa.
    if (linhas.children.length === 0) {
        linhas.append(modelo.content.cloneNode(true));
    }
    ajustar();
})();
</script>
