<?php

/**
 * "Pedir evento" (tela 5 do mockup dos formulários, RN-25, RN-27): quem pede, quando, o evento com os documentos
 * (RN-49), apoio do prédio e ciência. Os blocos comuns e os scripts são os da visita, em tmpl/pedido.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Visitas\RegraDosDocumentos;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Evento\HtmlView $this */

$blocos = dirname(__DIR__) . '/pedido/';
include $blocos . 'default_script.php';
$tela = $this->tela;
$iniciativas = [
    ['valor' => 'interna', 'texto' => Text::_('COM_CENTRO_PEDIDO_INTERNA')],
    ['valor' => 'cliente', 'texto' => Text::_('COM_CENTRO_PEDIDO_CLIENTE')],
];
$aceitos = implode(',', array_keys(RegraDosDocumentos::TIPOS));
?>
<div class="centro-pedido">
    <h1><?php echo Text::_('COM_CENTRO_EVENTO_TITULO'); ?></h1>
    <p class="centro-pedido__prazo"><?php echo Text::sprintf('COM_CENTRO_EVENTO_PRAZO', $this->prazoDias); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=evento.enviar'); ?>" method="post"
        enctype="multipart/form-data" id="centro-pedido" class="form-validate" novalidate
        data-gerente="<?php echo $this->ehGerente ? '1' : '0'; ?>"
        data-ocupacao="<?php echo Uri::base(); ?>index.php?option=com_centro&amp;task=pedido.ocupacao">
        <?php include $blocos . 'default_quem.php'; ?>
        <?php include $blocos . 'default_periodo.php'; ?>

        <h2><?php echo Text::_('COM_CENTRO_EVENTO_O_EVENTO'); ?></h2>
        <?php echo $tela->campo('evento_nome') . $tela->campo('evento_descricao') . $tela->campo('evento_cronograma')
            . $tela->varias('publicos', 'COM_CENTRO_EVENTO_PUBLICO', $this->publicos)
            . $tela->varias('necessidades', 'COM_CENTRO_EVENTO_NECESSIDADES', $this->necessidades); ?>
        <div class="control-group">
            <label for="jform_documentos"><?php echo Text::_('COM_CENTRO_EVENTO_DOCUMENTOS'); ?></label>
            <input class="form-control" type="file" id="jform_documentos" name="jform[documentos][]" multiple
                accept="<?php echo $this->escape($aceitos); ?>" aria-describedby="documentos-dica">
            <div class="form-text" id="documentos-dica">
                <?php echo Text::_('COM_CENTRO_EVENTO_DOCUMENTOS_DICA'); ?></div>
            <?php echo $tela->erro('documentos'); ?>
        </div>
        <?php echo $tela->simNao('de_projeto', 'COM_CENTRO_PEDIDO_DE_PROJETO', false); ?>
        <div class="centro-pedido__revela" data-revela="de_projeto"><?php echo $tela->campo('projeto'); ?></div>
        <?php echo Escolha::campo(
            'iniciativa',
            Text::_('COM_CENTRO_PEDIDO_INICIATIVA'),
            $iniciativas,
            $tela->valor('iniciativa'),
            '',
            $tela->erro('iniciativa')
        ); ?>

        <?php include $blocos . 'default_visitantes.php'; ?>
        <?php include $blocos . 'default_apoio.php'; ?>
        <?php include $blocos . 'default_ciencia.php'; ?>

        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary flex-fill validate">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR'); ?></button>
            <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
                <?php echo Text::_('COM_CENTRO_PEDIDO_CANCELAR'); ?></a>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php // RN-100: quem pediu sem login corrige os visitantes com o número e o código. ?>
    <p class="small mt-3"><a href="<?php echo Route::_('index.php?option=com_centro&view=visitantes'); ?>">
        <?php echo Text::_('COM_CENTRO_PEDIDO_CORRIGIR_LINK'); ?></a></p>
    <?php if ($this->emailSetor !== '') : ?>
        <p class="small mt-3">
            <?php echo $this->escape(Text::sprintf('COM_CENTRO_PEDIDO_PREFERE_EMAIL', $this->emailSetor)); ?></p>
    <?php endif; ?>
</div>
