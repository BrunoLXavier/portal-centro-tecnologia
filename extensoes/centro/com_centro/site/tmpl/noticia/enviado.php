<?php

/** Confirmação do envio de notícia, como a do pedido de visita (RN-39). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Site\Helper\TextoConfigurado;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Noticia\HtmlView $this */

$textos = TextoConfigurado::de('noticia');

$resumo = $this->resumo;
$texto = fn (string $chave): string => $this->escape((string) ($resumo[$chave] ?? ''));
$foto = ($resumo['foto'] ?? false) === true ? Text::_('COM_CENTRO_NOTICIA_FOTO_ENVIADA') : '';
$linhas = array_filter([
    'COM_CENTRO_NOTICIA_CAMPO_TITULO' => $texto('titulo'),
    'COM_CENTRO_NOTICIA_CATEGORIA' => $texto('categoria'),
    'COM_CENTRO_NOTICIA_FOTO_RESUMO' => $foto,
]);
?>
<div class="centro-pedido-enviado centro-noticia-enviada">
    <h1><?php echo $textos->linha('confirmacao_titulo', Text::_('COM_CENTRO_NOTICIA_ENVIADA_TITULO')); ?></h1>
    <?php // PEN-004: o e-mail sai coberto na captura dos achados; no texto mudado, a frase inteira. ?>
    <p<?php echo $textos->modelo('confirmacao_texto') === null ? '' : ' ' . DadoPessoal::ATRIBUTO; ?>><?php
    echo $textos->corpo(
        'confirmacao_texto',
        Text::sprintf('COM_CENTRO_NOTICIA_ENVIADA_RESPOSTA', DadoPessoal::marcar($texto('email'))),
        '',
        ['email' => (string) ($resumo['email'] ?? '')]
    ); ?></p>
    <h2><?php echo Text::_('COM_CENTRO_NOTICIA_ENVIADA_RESUMO'); ?></h2>
    <dl class="card card-body centro-conta__dados">
        <?php foreach ($linhas as $rotulo => $valor) : ?>
            <dt><?php echo Text::_($rotulo); ?></dt>
            <dd><?php echo $valor; ?></dd>
        <?php endforeach; ?>
    </dl>
    <p class="mt-3"><?php echo Text::_('COM_CENTRO_NOTICIA_ENVIADA_ACOMPANHAR'); ?></p>
    <div class="d-flex gap-2">
        <a class="btn btn-primary flex-fill" href="<?php echo Uri::root(); ?>">
            <?php echo Text::_('COM_CENTRO_VOLTAR_AO_INICIO'); ?></a>
        <a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_centro&view=noticia'); ?>">
            <?php echo Text::_('COM_CENTRO_NOTICIA_ENVIAR_OUTRA'); ?></a>
    </div>
</div>
