<?php

/**
 * RF-13: os campos do Microsoft Forms no registro do pedido: os só da visita, os só do evento (com os documentos,
 * RN-49) e os comuns. A natureza mostra um bloco ou o outro.
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visita\HtmlView $this */

$item = $this->item;
$baixar = static fn (int $id): string => Route::_(
    'index.php?option=com_centro&task=visita.documento&id=' . $id . '&' . Session::getFormToken() . '=1'
);
$tamanho = static fn (int $bytes): string => HTMLHelper::_('number.bytes', $bytes);
?>
<hr>
<?php echo $this->form->renderFieldset('forms_visita'); ?>
<?php echo $this->form->renderFieldset('forms_evento'); ?>
<?php if (($item->natureza ?? 'visita') === 'evento' || $this->documentos !== []) : ?>
    <div class="control-group">
        <div class="control-label">
            <span class="form-label"><?php echo Text::_('COM_CENTRO_VISITA_DOCUMENTOS'); ?></span>
        </div>
        <div class="controls">
            <?php if ($this->documentos === []) : ?>
                <p class="form-control-plaintext"><?php echo Text::_('COM_CENTRO_VISITA_SEM_DOCUMENTOS'); ?></p>
            <?php else : ?>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($this->documentos as $documento) : ?>
                        <li><a href="<?php echo $baixar($documento->id); ?>">
                            <?php echo $this->escape($documento->nomeOriginal); ?></a>
                            <span class="small text-muted"><?php echo $tamanho($documento->bytes); ?></span></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>
<?php echo $this->form->renderFieldset('forms_apoio'); ?>
<?php if (!empty($item->ciente_em)) : ?>
    <?php $ciente = HTMLHelper::_('date', $item->ciente_em, Text::_('COM_CENTRO_FORMATO_DATA_HORA')); ?>
    <p class="small text-muted"><?php echo Text::sprintf('COM_CENTRO_VISITA_CIENTE_EM', $ciente); ?></p>
<?php endif; ?>
