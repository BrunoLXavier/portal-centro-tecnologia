<?php

/**
 * Tela 7: enviar notícia, com ou sem login (RN-30, RN-31, RN-35, RN-37, RN-38), no padrão do pedido de visita:
 * "A notícia" primeiro, "Quem envia" no fim (mockup 2026-12-04-noticia-sem-login).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Noticias\NoticiaEnviada;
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
$rotulo = static fn (string $id, string $chave, bool $obrigatorio = false): string => '<label class="form-label" for="'
    . $id . '">' . Text::_($chave) . ($obrigatorio ? ' *' : '') . '</label>';
$texto = function (string $nome, string $chave, string $extra = '') use ($valor, $erro, $classe, $rotulo): string {
    return '<div class="control-group">' . $rotulo('jform_' . $nome, $chave, true)
        . '<input class="' . $classe($nome, 'form-control') . '" type="text" id="jform_' . $nome . '" name="jform['
        . $nome . ']" value="' . $valor($nome) . '" required ' . $extra . '>' . $erro($nome) . '</div>';
};
$autorizacoes = ['sem-pessoas' => 'COM_CENTRO_NOTICIA_SEM_PESSOAS', 'autorizada' => 'COM_CENTRO_NOTICIA_AUTORIZADA'];
?>
<div class="centro-pedido centro-noticia">
    <h1><?php echo Text::_('COM_CENTRO_NOTICIA_TITULO'); ?></h1>
    <p><?php echo Text::_('COM_CENTRO_NOTICIA_INTRO'); ?> <?php echo $this->escape($this->prazo); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=noticia.enviar'); ?>" method="post"
        id="centro-noticia" class="form-validate" enctype="multipart/form-data" novalidate>
        <h2><?php echo Text::_('COM_CENTRO_NOTICIA_A_NOTICIA'); ?></h2>
        <?php echo $texto('titulo', 'COM_CENTRO_NOTICIA_CAMPO_TITULO', 'maxlength="200"'); ?>
        <div class="control-group">
            <?php echo $rotulo('jform_texto', 'COM_CENTRO_NOTICIA_CAMPO_TEXTO', true); ?>
            <textarea class="<?php echo $classe('texto', 'form-control'); ?>" id="jform_texto" name="jform[texto]"
                rows="8" required aria-describedby="texto-dica"><?php echo $valor('texto'); ?></textarea>
            <div class="form-text" id="texto-dica"><?php echo Text::_('COM_CENTRO_NOTICIA_TEXTO_DICA'); ?></div>
            <?php echo $erro('texto'); ?>
        </div>
        <div class="control-group">
            <?php echo $rotulo('jform_categoria_id', 'COM_CENTRO_NOTICIA_CATEGORIA', true); ?>
            <select class="<?php echo $classe('categoria_id', 'form-select'); ?>" id="jform_categoria_id"
                name="jform[categoria_id]" required>
                <option value=""><?php echo Text::_('COM_CENTRO_SELECIONE'); ?></option>
                <?php foreach ($this->categorias as $categoria) : ?>
                    <?php $marcada = (string) $categoria->id === $valor('categoria_id'); ?>
                    <?php $nome = str_repeat('– ', max(0, (int) $categoria->level - 2)) . $categoria->title; ?>
                    <option value="<?php echo (int) $categoria->id; ?>"<?php echo $marcada ? ' selected' : ''; ?>>
                        <?php echo $this->escape($nome); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo $erro('categoria_id'); ?>
        </div>
        <div class="control-group">
            <?php echo $rotulo('jform_edicao_id', 'COM_CENTRO_NOTICIA_EDICAO'); ?>
            <select class="<?php echo $classe('edicao_id', 'form-select'); ?>" id="jform_edicao_id"
                name="jform[edicao_id]">
                <option value=""><?php echo Text::_('COM_CENTRO_NOTICIA_SEM_EDICAO'); ?></option>
                <?php foreach ($this->edicoes as $id => $nome) : ?>
                    <?php $marcada = (string) $id === $valor('edicao_id'); ?>
                    <option value="<?php echo $id; ?>"<?php echo $marcada ? ' selected' : ''; ?>>
                        <?php echo $this->escape($nome); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo $erro('edicao_id'); ?>
        </div>
        <div class="control-group">
            <?php echo $rotulo('jform_foto', 'COM_CENTRO_NOTICIA_FOTO'); ?>
            <input class="<?php echo $classe('foto', 'form-control'); ?>" type="file" id="jform_foto"
                name="jform[foto]" accept="image/jpeg,image/png,image/webp" aria-describedby="foto-dica">
            <div class="form-text" id="foto-dica"><?php echo Text::_('COM_CENTRO_NOTICIA_FOTO_DICA'); ?></div>
            <?php echo $erro('foto'); ?>
        </div>
        <div class="control-group">
            <?php echo $rotulo('jform_foto_descricao', 'COM_CENTRO_NOTICIA_FOTO_DESCRICAO'); ?>
            <input class="<?php echo $classe('foto_descricao', 'form-control'); ?>" type="text"
                id="jform_foto_descricao" name="jform[foto_descricao]" maxlength="150"
                value="<?php echo $valor('foto_descricao'); ?>" aria-describedby="descricao-dica">
            <div class="form-text" id="descricao-dica">
                <?php echo Text::_('COM_CENTRO_NOTICIA_FOTO_DESCRICAO_DICA'); ?></div>
            <?php echo $erro('foto_descricao'); ?>
        </div>
        <fieldset class="control-group">
            <legend class="form-label fs-6"><?php echo Text::_('COM_CENTRO_NOTICIA_AUTORIZACAO'); ?></legend>
            <?php foreach ($autorizacoes as $opcao => $chave) : ?>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="jform[autorizacao]"
                        id="jform_autorizacao_<?php echo $opcao; ?>" value="<?php echo $opcao; ?>"
                        <?php echo $valor('autorizacao') === $opcao ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="jform_autorizacao_<?php echo $opcao; ?>">
                        <?php echo Text::_($chave); ?></label>
                </div>
            <?php endforeach; ?>
            <?php echo $erro('autorizacao'); ?>
        </fieldset>

        <h2><?php echo Text::_('COM_CENTRO_NOTICIA_QUEM_ENVIA'); ?></h2>
        <?php echo $texto('nome', 'COM_CENTRO_PEDIDO_NOME', 'maxlength="150" autocomplete="name"'); ?>
        <div class="control-group">
            <?php echo $rotulo('jform_cargo_id', 'COM_CENTRO_PEDIDO_CARGO', true); ?>
            <select class="<?php echo $classe('cargo_id', 'form-select'); ?>" id="jform_cargo_id"
                name="jform[cargo_id]" required>
                <option value=""><?php echo Text::_('COM_CENTRO_SELECIONE'); ?></option>
                <?php foreach ($this->cargos as $cargo) : ?>
                    <?php $marcado = (string) $cargo->id === $valor('cargo_id'); ?>
                    <option value="<?php echo (int) $cargo->id; ?>"<?php echo $marcado ? ' selected' : ''; ?>>
                        <?php echo $this->escape($cargo->nome); ?></option>
                <?php endforeach; ?>
            </select>
            <?php echo $erro('cargo_id'); ?>
        </div>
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
