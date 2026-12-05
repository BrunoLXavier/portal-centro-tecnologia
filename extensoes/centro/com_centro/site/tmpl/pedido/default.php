<?php

/**
 * Tela 4: pedir visita (RF-12, RN-26), na ordem da configuração dos formulários (RN-116): quem pede, quando, a
 * visita, visitantes, apoio do prédio e ciência. Seleção para tudo, exceto nome, e-mail, telefone e os textos que a
 * lista não prevê (RN-01). Os blocos ficam em default_quem, default_periodo, default_visita, default_visitantes,
 * default_apoio e default_ciencia; os scripts, em default_script.
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

echo $this->loadTemplate('script');
$textos = $this->desenho->textos();
?>
<div class="centro-pedido">
    <h1><?php echo $textos->linha('titulo', Text::_('COM_CENTRO_PEDIDO_TITULO')); ?></h1>
    <?php echo $textos->introducao(); ?><p class="centro-pedido__prazo"><?php echo $textos->corpo(
        'faixa_prazo',
        Text::sprintf('COM_CENTRO_PEDIDO_PRAZO_VISITA', $this->prazoDias),
        'centro-pedido__prazo',
        ['prazo_dias' => (string) $this->prazoDias]
    ); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=pedido.enviar'); ?>" method="post"
        id="centro-pedido" class="form-validate" novalidate data-gerente="<?php echo $this->ehGerente ? '1' : '0'; ?>"
        data-ocupacao="<?php echo Uri::base(); ?>index.php?option=com_centro&amp;task=pedido.ocupacao">
        <?php echo $this->desenho->blocos([
            'solicitante' => fn (): string => $this->loadTemplate('quem'),
            'quando' => fn (): string => $this->loadTemplate('periodo'),
            'a_visita' => fn (): string => $this->loadTemplate('visita'),
            'visitantes' => fn (): string => $this->loadTemplate('visitantes'),
            'apoio' => fn (): string => $this->loadTemplate('apoio'),
            'ciencia' => fn (): string => $this->loadTemplate('ciencia'),
        ]); ?>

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
