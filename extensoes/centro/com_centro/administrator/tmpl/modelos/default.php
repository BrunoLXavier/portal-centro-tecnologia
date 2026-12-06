<?php

/** RF-74: a lista dos modelos, com "N de M" marcadores configurados e o aviso do conversor (RN-159). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\AbasDosCadastros;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Modelos\HtmlView $this */

$editar = 'index.php?option=com_centro&task=modelo.edit&id=';
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=modelos'); ?>" method="post"
    name="adminForm" id="adminForm">
    <?php echo AbasDosCadastros::html('modelos'); ?>
    <?php if (!$this->conversorNoAr) : ?>
        <div class="alert alert-warning"><?php echo Text::_('COM_CENTRO_MODELOS_CONVERSOR_FORA'); ?></div>
    <?php endif; ?>
    <p><?php echo Text::_('COM_CENTRO_MODELOS_EXPLICACAO'); ?></p>
    <div class="d-flex gap-2 mb-3">
        <label class="visually-hidden" for="busca"><?php echo Text::_('COM_CENTRO_MODELOS_BUSCA'); ?></label>
        <input type="search" class="form-control" id="busca" name="busca"
            value="<?php echo $this->escape($this->busca); ?>"
            placeholder="<?php echo Text::_('COM_CENTRO_MODELOS_BUSCA'); ?>">
        <button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
    </div>
    <?php if ($this->modelos === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_MODELOS_VAZIA'); ?></div>
    <?php else : ?>
        <table class="table" id="modelosList">
            <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_MODELOS'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_NOME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_CAMPO'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_ASSINATURA'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_MARCADORES'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_MODELO_PUBLICADO'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->modelos as $i => $modelo) : ?>
                    <?php
                    $total = count($modelo->marcadores);
                    $faltam = count($modelo->aConfigurar());
                    $campo = $this->campos[$modelo->formulario . '|' . $modelo->campo] ?? $modelo->campo;
                    ?>
                    <tr class="row<?php echo $i % 2; ?>">
                        <td class="text-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $modelo->id, false, 'cid', 'cb', $modelo->nome); ?>
                        </td>
                        <th scope="row">
                            <a href="<?php echo Route::_($editar . $modelo->id); ?>">
                                <?php echo $this->escape($modelo->nome); ?></a>
                        </th>
                        <td><?php echo $this->escape($campo); ?></td>
                        <td><?php echo Text::_($modelo->pedeAssinatura ? 'COM_CENTRO_SIM' : 'COM_CENTRO_NAO'); ?></td>
                        <?php if ($faltam > 0) : ?>
                            <td class="text-danger fw-bold">
                                <?php echo Text::sprintf('COM_CENTRO_MODELOS_FALTA', $total - $faltam, $total); ?></td>
                        <?php else : ?>
                            <td><?php echo Text::sprintf('COM_CENTRO_MODELOS_N_DE_M', $total, $total); ?></td>
                        <?php endif; ?>
                        <td><?php echo Text::_($modelo->publicado ? 'COM_CENTRO_SIM' : 'COM_CENTRO_NAO'); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
