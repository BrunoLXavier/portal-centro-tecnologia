<?php

/** Confirmação do pedido administrativo (RN-105): o número e, com conta, o caminho até Meus pedidos. */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\TextoConfigurado;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$textos = TextoConfigurado::de('administrativo');

$resumo = $this->resumo;
$numero = (int) ($resumo['numero'] ?? 0);
$tipo = (string) ($resumo['tipo'] ?? '');
?>
<div class="centro-pedido-enviado centro-administrativo-enviado">
    <h1><?php echo $textos->linha(
        'confirmacao_titulo',
        Text::_('COM_CENTRO_SITE_MANUTENCAO_ENVIADO_TITULO')
    ); ?></h1>
    <div class="card card-body">
        <?php // O robô que caiu na armadilha recebe a mesma tela, sem número (RN-23). ?>
        <?php if ($numero > 0) : ?>
            <div class="fw-medium"><?php echo Text::sprintf('COM_CENTRO_SITE_ADM_NUMERO', $numero); ?></div>
        <?php endif; ?>
        <?php if ($tipo !== '') : ?>
            <div class="small"><?php echo Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper($tipo)); ?></div>
        <?php endif; ?>
    </div>
    <p class="mt-3"><?php echo $textos->corpo('confirmacao_texto', Text::_('COM_CENTRO_SITE_ADM_AVISADO'), 'mt-3'); ?>
        <?php if ($numero > 0) : ?>
            <?php echo Text::sprintf('COM_CENTRO_SITE_MANUTENCAO_CITE', $numero); ?>
        <?php endif; ?></p>
    <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
        <?php echo Text::_('COM_CENTRO_VOLTAR_AO_INICIO'); ?></a>
</div>
