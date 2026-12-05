<?php

/** RN-106 (tela 13 do mockup da fase 5): tipo e texto breve, um por linha, gravados juntos. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Helper\AbasDosCadastros;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Tiposadministrativos\HtmlView $this */
?>
<?php echo AbasDosCadastros::html('tiposadministrativos'); ?>
<form action="<?php echo Route::_('index.php?option=com_centro&task=tiposadministrativos.salvar'); ?>" method="post">
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_ADM_TIPOS'); ?></caption>
        <thead>
            <tr>
                <th scope="col" class="w-25"><?php echo Text::_('COM_CENTRO_ADM_TIPO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_ADM_TEXTO_BREVE'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (TipoAdministrativo::cases() as $tipo) : ?>
                <?php $id = 'texto-' . $tipo->value; ?>
                <tr>
                    <th scope="row"><label for="<?php echo $id; ?>">
                        <?php echo Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper($tipo->value)); ?></label></th>
                    <td><input type="text" id="<?php echo $id; ?>" name="textos[<?php echo $tipo->value; ?>]"
                        class="form-control" maxlength="255"
                        value="<?php echo $this->escape($this->textos[$tipo->value] ?? ''); ?>"></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <button type="submit" class="btn btn-primary"><?php echo Text::_('JSAVE'); ?></button>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
