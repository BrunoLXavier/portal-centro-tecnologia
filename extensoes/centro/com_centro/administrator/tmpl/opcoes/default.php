<?php

/** Tela 11: listas de opções (RF-01, RN-02, RN-03). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Helper\AbasDosCadastros;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Opcoes\HtmlView $this */

$estados = [
    1 => ['unpublish', 'COM_CENTRO_ATIVA', 'COM_CENTRO_DESATIVAR', '', true, 'publish', 'publish'],
    0 => ['publish', 'COM_CENTRO_INATIVA', 'COM_CENTRO_ATIVAR', '', true, 'unpublish', 'unpublish'],
];
if ($this->podeGerir && $this->linhas !== []) {
    HTMLHelper::_('draggablelist.draggable');
}
$urlDaOrdem = 'index.php?option=com_centro&task=opcoes.saveOrderAjax&tmpl=component&' . Session::getFormToken() . '=1';
$confirmarExclusao = $this->escape((string) json_encode(Text::_('COM_CENTRO_CONFIRMA_EXCLUIR')));
$editar = 'index.php?option=com_centro&task=opcao.edit&id=';
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=opcoes'); ?>" method="post"
    name="adminForm" id="adminForm">
    <?php echo AbasDosCadastros::html('opcoes'); ?>
    <ul class="nav nav-pills mb-3" role="tablist" aria-label="<?php echo Text::_('COM_CENTRO_ESCOLHA_A_LISTA'); ?>">
        <?php foreach (Lista::naTelaDeListas() as $lista) : ?>
            <li class="nav-item">
                <a class="nav-link<?php echo $lista === $this->lista ? ' active' : ''; ?>"
                    <?php echo $lista === $this->lista ? 'aria-current="page"' : ''; ?>
                    href="<?php echo Route::_('index.php?option=com_centro&view=opcoes&lista=' . $lista->value); ?>">
                    <?php echo Text::_('COM_CENTRO_LISTA_' . strtoupper($lista->value)); ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <?php if ($this->sugestoes !== []) : ?>
        <div class="alert alert-info">
            <strong><?php echo Text::plural('COM_CENTRO_N_SUGESTOES_PENDENTES', count($this->sugestoes)); ?></strong>
            <?php echo Text::_('COM_CENTRO_VINDAS_DE_NAO_ESTA_NA_LISTA'); ?>
            <?php echo $this->escape(implode(', ', array_map(
                static fn ($sugestao): string => '"' . $sugestao->texto . '"',
                $this->sugestoes
            ))); ?>.
            <a href="<?php echo Route::_('index.php?option=com_centro&view=sugestoes'); ?>">
                <?php echo Text::_('COM_CENTRO_REVISAR_SUGESTOES'); ?></a>
        </div>
    <?php endif; ?>

    <?php if ($this->linhas === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_LISTA_VAZIA'); ?></div>
    <?php else : ?>
        <table class="table" id="opcoesList">
            <caption class="visually-hidden">
                <?php echo Text::_('COM_CENTRO_LISTA_' . strtoupper($this->lista->value)); ?>
            </caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col" class="w-1 text-center"><?php echo Text::_('COM_CENTRO_ORDEM'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_OPCAO_NOME'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_OPCAO_COMPLEMENTO'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_OPCAO_SITUACAO'); ?></th>
                    <th scope="col" class="w-5 text-center"><?php echo Text::_('COM_CENTRO_USOS'); ?></th>
                    <th scope="col" class="w-10">
                        <span class="visually-hidden"><?php echo Text::_('JACTION_DELETE'); ?></span>
                    </th>
                </tr>
            </thead>
            <tbody<?php if ($this->podeGerir) :
                ?> class="js-draggable" data-url="<?php echo $urlDaOrdem; ?>"
                    data-direction="asc" data-nested="false"<?php
                  endif; ?>>
                <?php foreach ($this->linhas as $i => ['opcao' => $opcao, 'usos' => $usos]) : ?>
                    <tr class="row<?php echo $i % 2; ?>" data-draggable-group="<?php echo $this->lista->value; ?>">
                        <td class="text-center">
                            <?php echo HTMLHelper::_('grid.id', $i, $opcao->id, false, 'cid', 'cb', $opcao->nome); ?>
                        </td>
                        <td class="text-center">
                            <span class="sortable-handler<?php echo $this->podeGerir ? '' : ' inactive'; ?>">
                                <span class="icon-ellipsis-v" aria-hidden="true"></span>
                                <span class="visually-hidden"><?php echo $opcao->ordem; ?></span>
                            </span>
                            <?php if ($this->podeGerir) : ?>
                                <input type="text" name="order[]" size="5" value="<?php echo $opcao->ordem; ?>"
                                    class="width-20 text-area-order hidden">
                            <?php endif; ?>
                        </td>
                        <th scope="row">
                            <?php if ($this->podeGerir) : ?>
                                <a href="<?php echo Route::_($editar . $opcao->id); ?>">
                                    <?php echo $this->escape($opcao->nome); ?></a>
                            <?php else : ?>
                                <?php echo $this->escape($opcao->nome); ?>
                            <?php endif; ?>
                        </th>
                        <td><?php echo $this->escape($opcao->complemento ?? ''); ?></td>
                        <td>
                            <?php echo HTMLHelper::_(
                                'jgrid.state',
                                $estados,
                                (int) $opcao->ativa,
                                $i,
                                'opcoes.',
                                $this->podeGerir
                            ); ?>
                            <?php echo Text::_($opcao->ativa ? 'COM_CENTRO_ATIVA' : 'COM_CENTRO_INATIVA'); ?>
                        </td>
                        <td class="text-center"><?php echo $usos; ?></td>
                        <td>
                            <?php if ($this->podeGerir && $opcao->podeSerExcluida($usos)) : ?>
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    onclick="if (confirm(<?php echo $confirmarExclusao; ?>))
                                        { Joomla.listItemTask('cb<?php echo $i; ?>', 'opcoes.delete'); }">
                                    <?php echo Text::_('JACTION_DELETE'); ?>
                                </button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p class="small text-muted"><?php echo Text::_('COM_CENTRO_REGRA_DAS_OPCOES'); ?></p>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
