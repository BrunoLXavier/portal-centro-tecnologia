<?php

/** Criar ou editar uma opção de lista (tela 11). */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Opcao\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
?>
<form action="<?php echo Route::_('index.php?option=com_centro&layout=edit&id=' . (int) $this->item->id); ?>"
    method="post" name="adminForm" id="opcao-form" class="form-validate">
    <div class="card">
        <div class="card-body">
            <?php echo $this->form->renderFieldset('opcao'); ?>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
