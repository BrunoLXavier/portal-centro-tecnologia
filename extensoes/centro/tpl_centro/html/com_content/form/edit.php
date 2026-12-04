<?php

/**
 * Tela 7: enviar pauta (RN-30, RN-31, RN-35). Erros ao lado de cada campo, vindos do plugin de regras de
 * publicação; o Joomla devolve o texto digitado. A foto vai num campo de arquivo comum, recebido pelo plugin.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Joomla\Component\Content\Site\View\Form\HtmlView $this */

$app = Factory::getApplication();
$erros = (array) $app->getSession()->get('centro.pauta.erros', []);
$app->getSession()->remove('centro.pauta.erros');
$erro = fn (string ...$codigos): string => implode('', array_map(
    fn (string $codigo): string => isset($erros[$codigo])
        ? '<div class="invalid-feedback d-block">' . $this->escape((string) $erros[$codigo]) . '</div>' : '',
    $codigos
));
$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$this->form->setFieldAttribute('catid', 'label', 'TPL_CENTRO_PAUTA_CATEGORIA');
$this->form->setFieldAttribute('articletext', 'description', 'TPL_CENTRO_PAUTA_TEXTO_DICA');
$proxima = Factory::getDate('first day of next month', $app->get('offset'));
$mes = mb_strtolower((string) HTMLHelper::_('date', $proxima->toSql(), 'F'));
$prazo = (int) ComponentHelper::getParams('com_centro')->get('prazo_pautas_dia', 5);
$descricao = (string) $this->form->getValue('image_intro_alt', 'images', '');
// Com o item de menu na ação, o Joomla aplica o "redirecionar depois de enviar" dele: "Meus envios".
$destino = 'index.php?option=com_content&a_id=' . (int) $this->item->id
    . '&Itemid=' . (int) $app->getMenu()->getActive()?->id;
?>
<div class="centro-pauta">
    <h1><?php echo Text::_('TPL_CENTRO_PAUTA_TITULO'); ?></h1>
    <p class="centro-conta__intro">
        <?php echo $this->escape(Text::sprintf('TPL_CENTRO_PAUTA_PRAZO', $mes, $prazo)); ?></p>
    <form action="<?php echo Route::_($destino); ?>"
        method="post" name="adminForm" id="adminForm" class="form-validate" enctype="multipart/form-data">
        <?php echo $this->form->renderField('title'); ?>
        <?php echo $this->form->renderField('articletext'); ?>
        <?php // Lista simples das categorias de Notícias, sem o seletor com busca do Joomla (chamados 24 e 25). ?>
        <div class="control-group">
            <label class="form-label" for="jform_catid"><?php echo Text::_('TPL_CENTRO_PAUTA_CATEGORIA'); ?> *</label>
            <select class="form-select required" id="jform_catid" name="jform[catid]" required>
                <option value=""><?php echo Text::_('TPL_CENTRO_SELECIONE'); ?></option>
                <?php foreach (Noticia::categoriasDaPauta() as $categoria) : ?>
                    <?php $marcada = (int) $categoria->id === (int) $this->form->getValue('catid'); ?>
                    <?php $nome = str_repeat('– ', max(0, (int) $categoria->level - 2)) . $categoria->title; ?>
                    <option value="<?php echo (int) $categoria->id; ?>"<?php echo $marcada ? ' selected' : ''; ?>>
                        <?php echo $this->escape($nome); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php echo $this->form->renderField('edicao-conecta', 'com_fields'); ?>
        <div class="control-group">
            <label class="form-label" for="jform_foto"><?php echo Text::_('TPL_CENTRO_PAUTA_FOTO'); ?></label>
            <input class="form-control" type="file" id="jform_foto" name="jform[foto]" aria-describedby="foto-dica"
                accept="image/jpeg,image/png,image/webp">
            <div class="form-text" id="foto-dica"><?php echo Text::_('TPL_CENTRO_PAUTA_FOTO_DICA'); ?></div>
            <?php echo $erro('foto_formato', 'foto_grande', 'foto_falhou'); ?>
        </div>
        <div class="control-group">
            <label class="form-label" for="jform_images_image_intro_alt">
                <?php echo Text::_('TPL_CENTRO_PAUTA_DESCRICAO'); ?></label>
            <input class="form-control" type="text" id="jform_images_image_intro_alt"
                name="jform[images][image_intro_alt]" value="<?php echo $this->escape($descricao); ?>"
                aria-describedby="descricao-dica">
            <div class="form-text" id="descricao-dica"><?php echo Text::_('TPL_CENTRO_PAUTA_DESCRICAO_DICA'); ?></div>
            <?php echo $erro('foto_sem_descricao'); ?>
        </div>
        <?php echo $this->form->renderField('autorizacao-imagem', 'com_fields'); ?>
        <?php echo $erro('foto_sem_autorizacao'); ?>
        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary flex-fill" name="task" value="article.save">
                <?php echo Text::_('TPL_CENTRO_PAUTA_ENVIAR'); ?></button>
            <button type="submit" class="btn btn-outline-primary" name="task" value="article.cancel" formnovalidate>
                <?php echo Text::_('TPL_CENTRO_PAUTA_CANCELAR'); ?></button>
        </div>
        <?php // O apelido é gerado pelo título; o campo vazio evita o aviso do PHP no salvar do Joomla. ?>
        <input type="hidden" name="jform[alias]" value="">
        <input type="hidden" name="return" value="<?php echo $this->return_page; ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
