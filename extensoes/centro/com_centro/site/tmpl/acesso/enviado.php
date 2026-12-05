<?php

/** Confirmação do pedido de acesso (tela 5 do mockup da fase 3, RN-91): o número e, com conta, o caminho. */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\TextoConfigurado;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Acesso\HtmlView $this */

$textos = TextoConfigurado::de('acesso');

$resumo = $this->resumo;
$numero = (int) ($resumo['numero'] ?? 0);
?>
<div class="centro-pedido-enviado centro-acesso-enviado">
    <h1><?php echo $textos->linha(
        'confirmacao_titulo',
        Text::_('COM_CENTRO_SITE_MANUTENCAO_ENVIADO_TITULO')
    ); ?></h1>
    <div class="card card-body">
        <?php // O robô que caiu na armadilha recebe a mesma tela, sem número (RN-23). ?>
        <?php if ($numero > 0) : ?>
            <div class="fw-medium"><?php echo Text::sprintf('COM_CENTRO_SITE_ACESSO_NUMERO', $numero); ?></div>
        <?php endif; ?>
        <div class="small"><?php echo $this->escape((string) ($resumo['recebe_nome'] ?? '')); ?></div>
    </div>
    <p class="mt-3"><?php echo $textos->corpo(
        'confirmacao_texto',
        Text::_('COM_CENTRO_SITE_ACESSO_AVISADA'),
        'mt-3'
    ); ?>
        <?php if ($numero > 0) : ?>
            <?php echo Text::sprintf('COM_CENTRO_SITE_MANUTENCAO_CITE', $numero); ?>
        <?php endif; ?></p>
    <div class="d-flex gap-2">
        <?php if (($resumo['com_conta'] ?? false) === true) : ?>
            <a class="btn btn-primary flex-fill"
                href="<?php echo Route::_('index.php?option=com_centro&view=meusenvios&layout=acessos'); ?>">
                <?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_VER_MINHAS'); ?></a>
        <?php endif; ?>
        <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
            <?php echo Text::_('COM_CENTRO_VOLTAR_AO_INICIO'); ?></a>
    </div>
</div>
