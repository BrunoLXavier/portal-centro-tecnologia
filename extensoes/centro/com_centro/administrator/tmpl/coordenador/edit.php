<?php

/** Criar ou editar: Quem está no prédio (tela 27, RN-42). */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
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
            <?php // RN-145: a conta do site é reconhecida pelo e-mail; a administração confere aqui. ?>
            <?php if ($this->temConta !== null) : ?>
                <div class="control-group">
                    <div class="control-label"><?php echo Text::_('COM_CENTRO_COORDENADOR_CONTA'); ?></div>
                    <div class="controls"><?php echo Text::_($this->temConta
                        ? 'COM_CENTRO_COORDENADOR_CONTA_ENCONTRADA' : 'COM_CENTRO_COORDENADOR_CONTA_NAO_ENCONTRADA'); ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
