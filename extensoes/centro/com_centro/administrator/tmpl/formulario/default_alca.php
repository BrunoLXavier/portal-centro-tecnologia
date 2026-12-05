<?php

/** A alça de arrastar, com Subir e Descer para quem usa o teclado (RN-83): o script põe o nome do item no botão. */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

?>
<span class="text-body-secondary" aria-hidden="true" title="<?php echo Text::_('COM_CENTRO_FORMULARIOS_ARRASTAR'); ?>"
    style="cursor:grab">⋮⋮</span>
<button type="button" class="btn btn-link btn-sm p-0 visually-hidden-focusable" data-mover="-1">
    <?php echo Text::_('COM_CENTRO_FORMULARIOS_SUBIR_BOTAO'); ?></button>
<button type="button" class="btn btn-link btn-sm p-0 visually-hidden-focusable" data-mover="1">
    <?php echo Text::_('COM_CENTRO_FORMULARIOS_DESCER_BOTAO'); ?></button>
