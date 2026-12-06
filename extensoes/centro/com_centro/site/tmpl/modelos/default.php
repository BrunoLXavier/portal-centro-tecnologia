<?php

/** Página "Modelos de documentos" (RN-160, tela 3 do mockup): só baixar o Word; preencher é dentro do formulário. */

declare(strict_types=1);

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Modelos\HtmlView $this */

?>
<div class="centro-modelos">
    <h1><?php echo Text::_('COM_CENTRO_SITE_MODELOS_TITULO'); ?></h1>
    <p class="lead"><?php echo Text::_('COM_CENTRO_SITE_MODELOS_INTRO'); ?></p>
    <?php if ($this->grupos === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_SITE_MODELOS_VAZIO'); ?></p>
    <?php endif; ?>
    <?php foreach ($this->grupos as $grupo => $linhas) : ?>
        <section class="centro-modelos__grupo">
            <h2><?php echo $this->escape($grupo); ?></h2>
            <?php foreach ($linhas as $linha) : ?>
                <?php $modelo = $linha['modelo'];
                $detalhe = Text::sprintf('COM_CENTRO_SITE_MODELOS_CAMPO', $linha['campo'])
                    . ($modelo->pedeAssinatura ? ' · ' . Text::_('COM_CENTRO_SITE_MODELOS_ASSINATURA') : ''); ?>
                <div class="centro-modelos__linha">
                    <div><?php echo $this->escape($modelo->nome); ?>
                        <small><?php echo $this->escape($detalhe); ?></small></div>
                    <div class="centro-modelos__acoes">
                        <a href="<?php echo Uri::base() . 'index.php?option=com_centro&task=modelo.baixar&id='
                            . $modelo->id; ?>"><?php echo Text::_('COM_CENTRO_SITE_MODELOS_BAIXAR'); ?></a>
                        <a href="<?php echo Route::_('index.php?option=com_centro&view=' . $linha['formulario']); ?>">
                            <?php echo Text::_('COM_CENTRO_SITE_MODELOS_ABRIR'); ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</div>
