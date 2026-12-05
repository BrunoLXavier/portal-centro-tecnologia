<?php

/** Criar ou editar uma coordenação (RN-140, RF-70). */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Coordenacao\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$acao = Route::_('index.php?option=com_centro&layout=edit&view=coordenacao&id=' . (int) $this->item->id);
?>
<form action="<?php echo $acao; ?>" method="post" name="adminForm" id="coordenacao-form" class="form-validate">
    <div class="card">
        <div class="card-body">
            <?php echo $this->form->renderFieldset('coordenacao'); ?>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
