<?php

/**
 * Página Contatos (RF-71, RN-143, tela 2 do mockup dos chamados 99 a 108): busca por nome, e-mail, unidade ou
 * coordenação, filtros por unidade e coordenação e os cartões do bloco Contatos (RN-141). A lista de coordenações
 * acompanha a unidade por um script pequeno; sem ele, o filtro vale no envio.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Contatos\HtmlView $this */

$filtro = $this->filtro;
$filtrando = $this->busca !== '' || $filtro->unidadeId !== null || $filtro->coordenacaoId !== null;
$limpar = Route::_('index.php?option=com_centro&view=contatos');
$this->getDocument()->getWebAssetManager()->useScript('com_centro.contatos');
?>
<div class="centro-contatos">
    <h1><?php echo Text::_('COM_CENTRO_CONTATOS_TITULO'); ?></h1>
    <p class="bloco-frase"><?php echo Text::_('COM_CENTRO_CONTATOS_FRASE'); ?></p>
    <?php // O formulário GET repete a view (seção 15 do AGENTS.md). ?>
    <form method="get" action="<?php echo Route::_('index.php'); ?>" class="centro-contatos__filtros" data-contatos>
        <input type="hidden" name="option" value="com_centro">
        <input type="hidden" name="view" value="contatos">
        <label class="visually-hidden" for="contatos-busca"><?php echo Text::_('COM_CENTRO_CONTATOS_BUSCAR'); ?></label>
        <input class="form-control" type="search" id="contatos-busca" name="busca"
            value="<?php echo $this->escape($this->busca); ?>"
            placeholder="<?php echo Text::_('COM_CENTRO_CONTATOS_BUSCAR'); ?>">
        <label class="visually-hidden" for="contatos-unidade">
            <?php echo Text::_('COM_CENTRO_CONTATOS_TODAS_UNIDADES'); ?></label>
        <select class="form-select" id="contatos-unidade" name="unidade">
            <option value=""><?php echo Text::_('COM_CENTRO_CONTATOS_TODAS_UNIDADES'); ?></option>
            <?php foreach ($this->opcoesDeUnidade as $id => $nome) : ?>
                <option value="<?php echo $id; ?>"<?php echo $id === $filtro->unidadeId ? ' selected' : ''; ?>>
                    <?php echo $this->escape($nome); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="contatos-coordenacao">
            <?php echo Text::_('COM_CENTRO_CONTATOS_TODAS_COORDENACOES'); ?></label>
        <select class="form-select" id="contatos-coordenacao" name="coordenacao">
            <option value=""><?php echo Text::_('COM_CENTRO_CONTATOS_TODAS_COORDENACOES'); ?></option>
            <?php foreach ($this->opcoesDeCoordenacao as $opcao) : ?>
                <?php $marcada = $opcao['id'] === $filtro->coordenacaoId ? ' selected' : ''; ?>
                <option value="<?php echo $opcao['id']; ?>" data-unidade="<?php echo $opcao['unidade']; ?>"<?php
                    echo $marcada; ?>><?php echo $this->escape($opcao['nome']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CENTRO_CONTATOS_FILTRAR'); ?></button>
        <?php if ($filtrando) : ?>
            <a href="<?php echo $limpar; ?>"><?php echo Text::_('COM_CENTRO_CONTATOS_LIMPAR'); ?></a>
        <?php endif; ?>
    </form>
    <?php if ($filtrando) : ?>
        <p class="small" role="status"><?php echo $this->busca === ''
            ? Text::plural('COM_CENTRO_CONTATOS_ENCONTRADOS', $this->encontrados)
            : Text::plural('COM_CENTRO_CONTATOS_ENCONTRADOS_PARA', $this->encontrados, $this->escape($this->busca));
        ?></p>
    <?php endif; ?>
    <?php echo LayoutHelper::render('centro.contatos', ['unidades' => $this->unidades]); ?>
    <?php if ($this->unidades === []) : ?>
        <p><?php echo Text::sprintf('COM_CENTRO_CONTATOS_NADA', '<a href="' . $limpar . '">'
            . Text::_('COM_CENTRO_CONTATOS_LIMPE') . '</a>'); ?></p>
    <?php endif; ?>
</div>
