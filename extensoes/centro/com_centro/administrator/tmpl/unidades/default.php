<?php

/** Tela 27: unidades de "Quem está no prédio", na ordem da página inicial, ordenadas por arrastar (RN-42). */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Unidades\HtmlView $this */

if ($this->podeGerir && $this->itens !== []) {
    HTMLHelper::_('draggablelist.draggable');
}
$urlDaOrdem = 'index.php?option=com_centro&task=unidades.saveOrderAjax&tmpl=component&'
    . Session::getFormToken() . '=1';
$editar = 'index.php?option=com_centro&task=unidade.edit&id=';
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=unidades'); ?>" method="post"
    name="adminForm" id="adminForm">
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link active" aria-current="page"
            href="<?php echo Route::_('index.php?option=com_centro&view=unidades'); ?>">
            <?php echo Text::_('COM_CENTRO_UNIDADES'); ?></a></li>
        <li class="nav-item"><a class="nav-link"
            href="<?php echo Route::_('index.php?option=com_centro&view=coordenacoes'); ?>">
            <?php echo Text::_('COM_CENTRO_COORDENACOES'); ?></a></li>
        <li class="nav-item"><a class="nav-link"
            href="<?php echo Route::_('index.php?option=com_centro&view=coordenadores'); ?>">
            <?php echo Text::_('COM_CENTRO_COORDENADORES'); ?></a></li>
    </ul>
    <?php if ($this->itens === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_UNIDADES_VAZIA'); ?></div>
    <?php else : ?>
        <table class="table" id="unidadesList">
            <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_UNIDADES'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col" class="w-1 text-center"><?php echo Text::_('COM_CENTRO_ORDEM'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_UNIDADE_NOME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_UNIDADE_TIPO'); ?></th>
                    <th scope="col" class="w-10 text-center"><?php echo Text::_('COM_CENTRO_COORDENADORES'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_OPCAO_SITUACAO'); ?></th>
                </tr>
            </thead>
            <tbody<?php if ($this->podeGerir) :
                ?> class="js-draggable" data-url="<?php echo $urlDaOrdem; ?>"
                    data-direction="asc" data-nested="false"<?php
                  endif; ?>>
                <?php foreach ($this->itens as $i => $unidade) : ?>
                    <tr class="row<?php echo $i % 2; ?>" data-draggable-group="unidades">
                        <td class="text-center">
                            <?php $nome = $unidade->nome; ?>
                            <?php echo HTMLHelper::_('grid.id', $i, $unidade->id, false, 'cid', 'cb', $nome); ?>
                        </td>
                        <td class="text-center">
                            <span class="sortable-handler<?php echo $this->podeGerir ? '' : ' inactive'; ?>">
                                <span class="icon-ellipsis-v" aria-hidden="true"></span>
                            </span>
                            <?php if ($this->podeGerir) : ?>
                                <input type="text" name="order[]" size="5"
                                    value="<?php echo (int) $unidade->ordem; ?>"
                                    class="width-20 text-area-order hidden">
                            <?php endif; ?>
                        </td>
                        <th scope="row">
                            <a href="<?php echo Route::_($editar . (int) $unidade->id); ?>">
                                <?php echo $this->escape($unidade->nome); ?></a>
                            <div class="small text-muted"><?php echo $this->escape($unidade->competencias); ?></div>
                        </th>
                        <td><?php echo Text::_('COM_CENTRO_TIPO_' . strtoupper((string) $unidade->tipo)); ?></td>
                        <td class="text-center"><?php echo (int) $unidade->coordenadores; ?></td>
                        <td>
                            <?php echo HTMLHelper::_(
                                'jgrid.published',
                                (int) $unidade->publicada,
                                $i,
                                'unidades.',
                                $this->podeGerir
                            ); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
