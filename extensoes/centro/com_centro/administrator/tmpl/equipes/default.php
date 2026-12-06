<?php

/**
 * Unidades e equipes (RN-165): cada unidade abre e mostra os gestores ligados só a ela e as coordenações, com os
 * gestores de cada uma. A ordem das unidades muda arrastando a linha; busca, inativas, abrir e fechar no navegador.
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Equipes\HtmlView $this */

if ($this->podeGerir) {
    HTMLHelper::_('draggablelist.draggable');
}
$this->getDocument()->getWebAssetManager()
    ->registerAndUseScript('com_centro.equipes', 'com_centro/equipes.js', [], ['defer' => true]);
$urlDaOrdem = 'index.php?option=com_centro&task=unidades.saveOrderAjax&tmpl=component&'
    . Session::getFormToken() . '=1';
$ramos = array_values(array_filter($this->arvore, static fn (array $ramo): bool => $ramo['unidade'] !== null));
$semUnidade = array_values(array_filter($this->arvore, static fn (array $ramo): bool => $ramo['unidade'] === null));
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=equipes'); ?>" method="post"
    name="adminForm" id="adminForm" data-equipes>
    <div class="centro-equipes__barra">
        <label class="visually-hidden" for="centro-procurar-equipe">
            <?php echo Text::_('COM_CENTRO_EQUIPES_PROCURAR'); ?></label>
        <input type="search" class="form-control" id="centro-procurar-equipe" data-equipes-busca
            placeholder="<?php echo Text::_('COM_CENTRO_EQUIPES_PROCURAR'); ?>">
        <div class="form-check">
            <input type="checkbox" class="form-check-input" id="centro-inativas" data-equipes-inativas>
            <label class="form-check-label" for="centro-inativas">
                <?php echo Text::_('COM_CENTRO_EQUIPES_INATIVAS'); ?></label>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-equipes-abrir>
            <?php echo Text::_('COM_CENTRO_EQUIPES_ABRIR'); ?></button>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-equipes-fechar>
            <?php echo Text::_('COM_CENTRO_EQUIPES_FECHAR'); ?></button>
    </div>
    <p class="form-text centro-equipes__dica"><?php echo Text::_('COM_CENTRO_EQUIPES_DICA'); ?></p>
    <?php if ($ramos === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_UNIDADES_VAZIA'); ?></div>
    <?php endif; ?>
    <table class="table centro-equipes">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_EQUIPES'); ?></caption>
        <tbody<?php if ($this->podeGerir) :
            ?> class="js-draggable" data-url="<?php echo $urlDaOrdem; ?>" data-direction="asc" data-nested="false"<?php
              endif; ?>>
            <?php foreach ($ramos as $ramo) :
                $unidade = $ramo['unidade'];
                $this->ramo = $ramo;
                ?>
            <tr data-draggable-group="unidades" data-equipes-unidade
                <?php echo (int) $unidade->publicada === 1 ? '' : 'data-equipes-inativa hidden'; ?>>
                <td>
                    <?php echo $this->loadTemplate('unidade'); ?>
                    <input type="text" name="order[]" value="<?php echo (int) $unidade->ordem; ?>" class="hidden"
                        aria-hidden="true" tabindex="-1">
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="form-text" data-equipes-vazio hidden><?php echo Text::_('COM_CENTRO_EQUIPES_NADA_ENCONTRADO'); ?></p>
    <?php foreach ($semUnidade as $ramo) :
        $this->ramo = $ramo;
        ?>
        <?php echo $this->loadTemplate('unidade'); ?>
    <?php endforeach; ?>
    <p class="form-text"><?php echo Text::_('COM_CENTRO_EQUIPES_AJUDA'); ?></p>
    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
