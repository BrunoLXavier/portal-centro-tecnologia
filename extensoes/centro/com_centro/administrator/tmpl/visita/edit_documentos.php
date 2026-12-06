<?php

/** RN-49: os documentos do evento, na aba Pedido da visita (RN-167); só se baixam pelo painel. */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visita\HtmlView $this */

if (($this->item->natureza ?? 'visita') !== 'evento' && $this->documentos === []) {
    return;
}
$baixar = static fn (int $id): string => Route::_(
    'index.php?option=com_centro&task=visita.documento&id=' . $id . '&' . Session::getFormToken() . '=1'
);
$tamanho = static fn (int $bytes): string => HTMLHelper::_('number.bytes', $bytes);
?>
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
