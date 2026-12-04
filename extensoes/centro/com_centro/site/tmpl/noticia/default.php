<?php

/**
 * Tela 7: enviar notícia, com ou sem login (RN-30, RN-31, RN-35, RN-37, RN-38), no padrão do pedido de visita:
 * "A notícia" primeiro, "Quem envia" no fim (mockup 2026-12-04-noticia-sem-login). Categoria opcional, sem
 * edição nem seção da Conecta News, e um campo só de fotos, cada uma com a sua autorização (achados 84 a 86).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Noticia\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('form.validate');
$valor = fn (string $nome): string => $this->escape((string) ($this->dados[$nome] ?? ''));
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$classe = fn (string $nome, string $base): string => $base . (isset($this->erros[$nome]) ? ' is-invalid' : '');
// Rótulo como o do formulário do Joomla no pedido de visita, colado ao campo.
$rotulo = static fn (string $id, string $chave, bool $obrigatorio = false): string => '<label for="'
    . $id . '">' . Text::_($chave) . ($obrigatorio ? ' *' : '') . '</label>';
$texto = function (string $nome, string $chave, string $extra = '') use ($valor, $erro, $classe, $rotulo): string {
    return '<div class="control-group">' . $rotulo('jform_' . $nome, $chave, true)
        . '<input class="' . $classe($nome, 'form-control') . '" type="text" id="jform_' . $nome . '" name="jform['
        . $nome . ']" value="' . $valor($nome) . '" required ' . $extra . '>' . $erro($nome) . '</div>';
};
// Lista em linhas ou em seleção, conforme o tamanho (RN-06, chamado 60).
$lista = fn (string $nome, string $rotulo, array $opcoes, string $vazio = ''): string => Escolha::campo(
    $nome,
    Text::_($rotulo),
    $opcoes,
    (string) ($this->dados[$nome] ?? ''),
    $vazio === '' ? '' : Text::_($vazio),
    $erro($nome)
);
$opcional = fn (string $nome, string $chave, string $extra): string => '<div class="control-group">'
    . $rotulo('jform_' . $nome, $chave) . '<input class="' . $classe($nome, 'form-control') . '" type="text" id="jform_'
    . $nome . '" name="jform[' . $nome . ']" value="' . $valor($nome) . '" ' . $extra . '>' . $erro($nome) . '</div>';
?>
<div class="centro-pedido centro-noticia">
    <h1><?php echo Text::_('COM_CENTRO_NOTICIA_TITULO'); ?></h1>
    <p><?php echo Text::_('COM_CENTRO_NOTICIA_INTRO'); ?> <?php echo $this->escape($this->prazo); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=noticia.enviar'); ?>" method="post"
        id="centro-noticia" class="form-validate" enctype="multipart/form-data" novalidate>
        <h2><?php echo Text::_('COM_CENTRO_NOTICIA_A_NOTICIA'); ?></h2>
        <?php echo $this->loadTemplate('sobre'); ?>
        <?php echo $texto('titulo', 'COM_CENTRO_NOTICIA_CAMPO_TITULO', 'maxlength="200"'); ?>
        <div class="control-group">
            <?php echo $rotulo('jform_texto', 'COM_CENTRO_NOTICIA_CAMPO_TEXTO', true); ?>
            <textarea class="<?php echo $classe('texto', 'form-control'); ?>" id="jform_texto" name="jform[texto]"
                rows="8" required aria-describedby="texto-dica"><?php echo $valor('texto'); ?></textarea>
            <div class="form-text" id="texto-dica"><?php echo Text::_('COM_CENTRO_NOTICIA_TEXTO_DICA'); ?></div>
            <?php echo $erro('texto'); ?>
        </div>
        <?php $semCategoria = 'COM_CENTRO_NOTICIA_SEM_CATEGORIA'; ?>
        <?php echo $lista('categoria_id', 'COM_CENTRO_NOTICIA_CATEGORIA', $this->categorias, $semCategoria); ?>
        <?php echo $this->loadTemplate('fotos'); ?>
        <h3 class="h6 mt-3"><?php echo Text::_('COM_CENTRO_NOTICIA_BOTAO'); ?></h3>
        <p class="form-text mt-0"><?php echo Text::_('COM_CENTRO_NOTICIA_BOTAO_DICA'); ?></p>
        <?php echo $opcional('botao_texto', 'COM_CENTRO_NOTICIA_BOTAO_TEXTO', 'maxlength="60"'); ?>
        <?php $endereco = 'maxlength="255" inputmode="url"'; ?>
        <?php echo $opcional('botao_endereco', 'COM_CENTRO_NOTICIA_BOTAO_ENDERECO', $endereco); ?>

        <h2><?php echo Text::_('COM_CENTRO_NOTICIA_QUEM_ENVIA'); ?></h2>
        <?php echo $texto('nome', 'COM_CENTRO_PEDIDO_NOME', 'maxlength="150" autocomplete="name"'); ?>
        <?php echo $lista('unidade_id', 'COM_CENTRO_PEDIDO_UNIDADE', $this->unidades); ?>
        <?php echo $lista('cargo_id', 'COM_CENTRO_PEDIDO_CARGO', $this->cargos); ?>
        <?php echo $texto('email', 'COM_CENTRO_PEDIDO_EMAIL', 'maxlength="150" autocomplete="email"'); ?>
        <p class="small"><?php echo Text::_('COM_CENTRO_PEDIDO_DADOS_SO_ADMINISTRACAO'); ?></p>

        <?php // Armadilha para robôs (RN-23, RN-38): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[<?php echo NoticiaEnviada::ARMADILHA; ?>]" id="jform_site_web" value=""
                tabindex="-1" autocomplete="off">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill validate">
                <?php echo Text::_('COM_CENTRO_ENVIAR_PAUTA'); ?></button>
            <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
                <?php echo Text::_('COM_CENTRO_PEDIDO_CANCELAR'); ?></a>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php if ($this->emailSetor !== '') : ?>
        <p class="small mt-3">
            <?php echo $this->escape(Text::sprintf('COM_CENTRO_PEDIDO_PREFERE_EMAIL', $this->emailSetor)); ?></p>
    <?php endif; ?>
</div>
