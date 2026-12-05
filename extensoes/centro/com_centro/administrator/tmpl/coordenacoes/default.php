<?php

/** RF-70: coordenações de "Quem está no prédio"; a sem unidade aparece em destaque e não entra nos pedidos (RN-140). */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Coordenacoes\HtmlView $this */

$editar = 'index.php?option=com_centro&task=coordenacao.edit&id=';
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=coordenacoes'); ?>" method="post"
    name="adminForm" id="adminForm">
    <ul class="nav nav-tabs mb-3">
        <li class="nav-item"><a class="nav-link"
            href="<?php echo Route::_('index.php?option=com_centro&view=unidades'); ?>">
            <?php echo Text::_('COM_CENTRO_UNIDADES'); ?></a></li>
        <li class="nav-item"><a class="nav-link active" aria-current="page"
            href="<?php echo Route::_('index.php?option=com_centro&view=coordenacoes'); ?>">
            <?php echo Text::_('COM_CENTRO_COORDENACOES'); ?></a></li>
        <li class="nav-item"><a class="nav-link"
            href="<?php echo Route::_('index.php?option=com_centro&view=coordenadores'); ?>">
            <?php echo Text::_('COM_CENTRO_COORDENADORES'); ?></a></li>
    </ul>
    <div class="d-flex gap-2 mb-3">
        <label class="visually-hidden" for="busca"><?php echo Text::_('JSEARCH_FILTER'); ?></label>
        <input type="search" class="form-control" id="busca" name="busca"
            value="<?php echo $this->escape($this->filtros['busca']); ?>"
            placeholder="<?php echo Text::_('JSEARCH_FILTER'); ?>">
        <label class="visually-hidden" for="unidade"><?php echo Text::_('COM_CENTRO_COORDENADOR_UNIDADE'); ?></label>
        <select class="form-select w-auto" id="unidade" name="unidade" onchange="this.form.submit()">
            <option value="0"><?php echo Text::_('COM_CENTRO_COORDENACOES_TODAS_UNIDADES'); ?></option>
            <?php foreach ($this->unidades as $unidade) : ?>
                <?php $marcada = (int) $unidade->id === $this->filtros['unidade'] ? ' selected' : ''; ?>
                <option value="<?php echo (int) $unidade->id; ?>"<?php echo $marcada; ?>>
                    <?php echo $this->escape((string) $unidade->nome); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
    </div>
    <?php if ($this->itens === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_COORDENACOES_VAZIA'); ?></div>
    <?php else : ?>
        <table class="table" id="coordenacoesList">
            <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_COORDENACOES'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENACAO_NOME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENADOR_UNIDADE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENACAO_GESTORES'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_CENTROS_CUSTO'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->itens as $i => $coordenacao) : ?>
                    <tr class="row<?php echo $i % 2; ?>">
                        <td class="text-center">
                            <?php $nome = $coordenacao->nome; ?>
                            <?php echo HTMLHelper::_('grid.id', $i, $coordenacao->id, false, 'cid', 'cb', $nome); ?>
                        </td>
                        <th scope="row">
                            <a href="<?php echo Route::_($editar . (int) $coordenacao->id); ?>">
                                <?php echo $this->escape($coordenacao->nome); ?></a>
                        </th>
                        <?php if ($coordenacao->unidade === null) : ?>
                            <td class="text-danger fw-bold">
                                <?php echo Text::_('COM_CENTRO_COORDENACAO_SEM_UNIDADE'); ?></td>
                        <?php else : ?>
                            <td><?php echo $this->escape((string) $coordenacao->unidade); ?></td>
                        <?php endif; ?>
                        <td><?php echo $this->escape((string) $coordenacao->gestores); ?></td>
                        <td><?php echo $this->escape((string) $coordenacao->centros_custo); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
