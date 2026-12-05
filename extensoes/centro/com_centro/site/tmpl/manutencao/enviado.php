<?php

/** Confirmação do pedido de manutenção (tela 5 do mockup da fase 2, RN-59): o número e, com conta, o caminho. */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\TextoConfigurado;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Manutencao\HtmlView $this */

$textos = TextoConfigurado::de('manutencao');

$resumo = $this->resumo;
$numero = (int) ($resumo['numero'] ?? 0);
$detalhe = static fn (string $prefixo, string $chave): string
    => Text::_($prefixo . strtoupper((string) ($resumo[$chave] ?? '')));
?>
<div class="centro-pedido-enviado centro-manutencao-enviada">
    <h1><?php echo $textos->linha(
        'confirmacao_titulo',
        Text::_('COM_CENTRO_SITE_MANUTENCAO_ENVIADO_TITULO')
    ); ?></h1>
    <div class="card card-body">
        <?php // O robô que caiu na armadilha recebe a mesma tela, sem número (RN-23). ?>
        <?php if ($numero > 0) : ?>
            <div class="fw-medium"><?php echo Text::sprintf('COM_CENTRO_SITE_MANUTENCAO_NUMERO', $numero); ?></div>
        <?php endif; ?>
        <div class="small"><?php echo $detalhe('COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE_', 'prioridade')
            . ' · ' . $detalhe('COM_CENTRO_SITE_MANUTENCAO_TIPO_', 'tipo'); ?></div>
    </div>
    <p class="mt-3"><?php echo $textos->corpo(
        'confirmacao_texto',
        Text::_('COM_CENTRO_SITE_MANUTENCAO_AVISADA'),
        'mt-3'
    ); ?>
        <?php if ($numero > 0) : ?>
            <?php echo Text::sprintf('COM_CENTRO_SITE_MANUTENCAO_CITE', $numero); ?>
        <?php endif; ?></p>
    <div class="d-flex gap-2">
        <?php if (($resumo['com_conta'] ?? false) === true) : ?>
            <a class="btn btn-primary flex-fill"
                href="<?php echo Route::_('index.php?option=com_centro&view=meusenvios&layout=manutencoes'); ?>">
                <?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_VER_MINHAS'); ?></a>
        <?php endif; ?>
        <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
            <?php echo Text::_('COM_CENTRO_VOLTAR_AO_INICIO'); ?></a>
    </div>
</div>
