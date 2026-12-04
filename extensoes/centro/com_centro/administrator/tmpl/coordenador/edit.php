<?php

/** Criar ou editar: Quem está no prédio (tela 27, RN-42). */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Coordenador\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$acao = Route::_('index.php?option=com_centro&layout=edit&view=coordenador&id=' . (int) $this->item->id);
?>
<form action="<?php echo $acao; ?>" method="post" name="adminForm" id="coordenador-form" class="form-validate">
    <div class="card">
        <div class="card-body">
            <?php echo $this->form->renderFieldset('coordenador'); ?>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
