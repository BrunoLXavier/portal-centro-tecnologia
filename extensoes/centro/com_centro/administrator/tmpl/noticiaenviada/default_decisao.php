<?php

/** RN-30, RN-39, RN-168: a decisão da notícia enviada, na coluna parada: transformar, descartar ou a situação. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Infra\Noticias\RepositorioDeNoticiasEnviadasJoomla as Enviadas;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Noticiaenviada\HtmlView $this */

$item = $this->item;
$recebida = $item->estado === Enviadas::RECEBIDA;
$acao = Route::_('index.php?option=com_centro&id=' . (int) $item->id);
$editarArtigo = 'index.php?option=com_content&task=article.edit&id=';
?>
<?php if (!$recebida) : ?>
<h2 class="h5"><?php echo Text::_('COM_CENTRO_NOTICIA_SITUACAO'); ?></h2>
<p><?php echo Text::_('COM_CENTRO_NOTICIAS_' . strtoupper($item->estado)); ?>
    <?php if ($item->motivo !== null) : ?>
        (<?php echo $this->escape($item->motivo); ?>)
    <?php endif; ?>
    <?php if ((int) $item->artigo_id > 0) : ?>
        <?php $artigo = Route::_($editarArtigo . (int) $item->artigo_id); ?>
        <br><a href="<?php echo $artigo; ?>"><?php echo Text::_('COM_CENTRO_NOTICIA_ABRIR_ARTIGO'); ?></a>
    <?php endif; ?>
</p>
<?php endif; ?>
<?php if ($recebida && $this->podeTratar) : ?>
    <form action="<?php echo $acao; ?>" method="post">
        <button type="submit" class="btn btn-primary w-100" name="task" value="noticiaenviada.transformar">
            <?php echo Text::_('COM_CENTRO_NOTICIA_TRANSFORMAR'); ?></button>
        <p class="form-text"><?php echo Text::_('COM_CENTRO_NOTICIA_TRANSFORMAR_DICA'); ?></p>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <form action="<?php echo $acao; ?>" method="post" class="mt-3">
        <label class="form-label" for="motivo_id"><?php echo Text::_('COM_CENTRO_NOTICIA_MOTIVO'); ?></label>
        <select class="form-select" id="motivo_id" name="motivo_id" required>
            <option value=""><?php echo Text::_('COM_CENTRO_SELECIONE'); ?></option>
            <?php foreach ($this->motivos as $motivo) : ?>
                <option value="<?php echo (int) $motivo->id; ?>"><?php echo $this->escape($motivo->nome); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-outline-danger mt-2" name="task" value="noticiaenviada.descartar">
            <?php echo Text::_('COM_CENTRO_NOTICIA_DESCARTAR'); ?></button>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
<?php endif; ?>
