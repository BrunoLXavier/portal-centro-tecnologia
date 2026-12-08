<?php

/**
 * RN-102 e RN-103 (tela 7 do mockup da fase 4): a lista da recepção de um dia, com dia anterior, hoje, próximo dia,
 * busca por nome ou empresa, "Imprimir" e "Adicionar visitante avulso".
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Firjan\Component\Centro\Administrator\Helper\Subtitulo;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visitantesdodia\HtmlView $this */

$avulso = Route::_('index.php?option=com_centro&view=visitanteavulso&dia=' . $this->dia->format('Y-m-d'));
?>
<?php echo Subtitulo::de(Text::_('COM_CENTRO_VISITANTES_DIA_SUB')); ?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-outline-secondary" href="<?php echo Route::_($this->endereco($this->dia->modify('-1 day'))); ?>">
        <?php echo Text::_('COM_CENTRO_VISITANTES_ANTERIOR'); ?></a>
    <a class="btn btn-outline-secondary" href="<?php echo Route::_($this->endereco($this->hoje)); ?>">
        <?php echo Text::_('COM_CENTRO_VISITANTES_HOJE'); ?></a>
    <a class="btn btn-outline-secondary" href="<?php echo Route::_($this->endereco($this->dia->modify('+1 day'))); ?>">
        <?php echo Text::_('COM_CENTRO_VISITANTES_PROXIMO'); ?></a>
    <?php // O formulário GET repete a view e o dia (seção 15 do AGENTS.md). ?>
    <form action="<?php echo Route::_('index.php'); ?>" method="get" class="d-flex gap-2">
        <input type="hidden" name="option" value="com_centro">
        <input type="hidden" name="view" value="visitantesdodia">
        <input type="hidden" name="dia" value="<?php echo $this->dia->format('Y-m-d'); ?>">
        <label class="visually-hidden" for="filtro-busca"><?php echo Text::_('COM_CENTRO_VISITANTES_BUSCAR'); ?></label>
        <input type="search" id="filtro-busca" name="busca" class="form-control w-auto" autocomplete="off"
            value="<?php echo $this->escape($this->busca); ?>"
            placeholder="<?php echo Text::_('COM_CENTRO_VISITANTES_BUSCAR'); ?>">
        <button type="submit" class="btn btn-outline-primary">
            <?php echo Text::_('COM_CENTRO_MANUTENCAO_BUSCAR'); ?></button>
    </form>
    <a class="btn btn-primary" target="_blank" rel="noopener"
        href="<?php echo Route::_($this->endereco($this->dia, 'imprimir')); ?>">
        <?php echo Text::_('COM_CENTRO_VISITANTES_IMPRIMIR'); ?></a>
    <a class="btn btn-outline-primary" href="<?php echo $avulso; ?>">
        <?php echo Text::_('COM_CENTRO_VISITANTES_AVULSO_ADICIONAR'); ?></a>
</div>
<?php echo $this->loadTemplate('tabela'); ?>
<p class="small text-muted"><?php echo Text::_('COM_CENTRO_VISITANTES_SO_APROVADOS'); ?></p>
<?php echo OpcoesDaTela::painel('visitantes'); ?>
