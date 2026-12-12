<?php

/** Tela 5: pedido de visita enviado (RF-12). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Site\Helper\TextoConfigurado;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$textos = TextoConfigurado::de('visita');

$resumo = $this->resumo;
$texto = fn (string $chave): string => $this->escape((string) ($resumo[$chave] ?? ''));
?>
<div class="centro-pedido-enviado">
    <h1><?php echo $textos->linha('confirmacao_titulo', Text::_('COM_CENTRO_ENVIADO_TITULO')); ?></h1>
    <?php // PEN-004: o e-mail sai coberto na captura dos achados; no texto mudado, a frase inteira. ?>
    <p<?php echo $textos->modelo('confirmacao_texto') === null ? '' : ' ' . DadoPessoal::ATRIBUTO; ?>><?php
    echo $textos->corpo(
        'confirmacao_texto',
        Text::sprintf('COM_CENTRO_ENVIADO_RESPOSTA', DadoPessoal::marcar($texto('email'))),
        '',
        ['email' => (string) ($resumo['email'] ?? '')]
    ); ?></p>
    <h2><?php echo Text::_('COM_CENTRO_ENVIADO_RESUMO'); ?></h2>
    <div class="card card-body">
        <div class="small"><?php echo $texto('quando'); ?></div>
        <div class="fw-medium"><?php echo $texto('organizacao'); ?></div>
        <div class="small"><?php echo Text::sprintf(
            'COM_CENTRO_ENVIADO_SALA_OBJETIVO',
            $resumo['sala'] === '' ? Text::_('COM_CENTRO_SEM_PREFERENCIA') : $texto('sala'),
            $texto('objetivo')
        ); ?></div>
        <?php if ($resumo['conflito'] === true) : ?>
            <div class="small text-warning-emphasis mt-1">
                <?php echo Text::_('COM_CENTRO_ENVIADO_COM_CONFLITO'); ?></div>
        <?php endif; ?>
    </div>
    <?php include JPATH_COMPONENT . '/tmpl/pedido/enviado_codigo.php'; ?>
    <p class="mt-3"><?php echo Text::_('COM_CENTRO_ENVIADO_AGENDA'); ?></p>
    <?php // RN-54: o lembrete vale só para quem pediu com a conta. ?>
    <?php if (!(Factory::getApplication()->getIdentity()?->guest ?? true)) : ?>
        <p class="small"><?php echo Text::_('COM_CENTRO_ENVIADO_LEMBRETE'); ?></p>
    <?php endif; ?>
    <div class="d-flex gap-2">
        <a class="btn btn-primary flex-fill" href="<?php echo Uri::root(); ?>">
            <?php echo Text::_('COM_CENTRO_VOLTAR_AO_INICIO'); ?></a>
        <a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_centro&view=pedido'); ?>">
            <?php echo Text::_('COM_CENTRO_PEDIR_OUTRA'); ?></a>
    </div>
</div>
