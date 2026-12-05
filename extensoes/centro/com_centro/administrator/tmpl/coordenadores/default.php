<?php

/** Tela 27: coordenadores de "Quem está no prédio" (RN-42); o ramal só aparece no site para quem entrou (RN-43). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\AbasDosCadastros;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Coordenadores\HtmlView $this */

$editar = 'index.php?option=com_centro&task=coordenador.edit&id=';
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=coordenadores'); ?>" method="post"
    name="adminForm" id="adminForm">
    <?php echo AbasDosCadastros::html('coordenadores'); ?>
    <?php if ($this->itens === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_COORDENADORES_VAZIA'); ?></div>
    <?php else : ?>
        <table class="table" id="coordenadoresList">
            <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_COORDENADORES'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENADOR_NOME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENADOR_CARGO'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENADOR_UNIDADE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENACOES'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_COORDENADOR_EMAIL'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_COORDENADOR_RAMAL'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_COORDENADOR_DESTAQUE'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->itens as $i => $coordenador) : ?>
                    <tr class="row<?php echo $i % 2; ?>">
                        <td class="text-center">
                            <?php $nome = $coordenador->nome; ?>
                            <?php echo HTMLHelper::_('grid.id', $i, $coordenador->id, false, 'cid', 'cb', $nome); ?>
                        </td>
                        <th scope="row">
                            <a href="<?php echo Route::_($editar . (int) $coordenador->id); ?>">
                                <?php echo $this->escape($coordenador->nome); ?></a>
                        </th>
                        <?php $cargo = 'COM_CENTRO_COORDENADOR_CARGO_' . strtoupper($coordenador->cargo); ?>
                        <td><?php echo Text::_($cargo); ?></td>
                        <td><?php echo $this->escape((string) $coordenador->unidade); ?></td>
                        <td><?php echo $this->escape((string) $coordenador->coordenacoes); ?></td>
                        <td><?php echo $this->escape($coordenador->email); ?></td>
                        <td><?php echo $this->escape($coordenador->ramal); ?></td>
                        <?php $destaque = (int) $coordenador->destaque === 1 ? 'COM_CENTRO_SIM' : 'COM_CENTRO_NAO'; ?>
                        <td><?php echo Text::_($destaque); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
