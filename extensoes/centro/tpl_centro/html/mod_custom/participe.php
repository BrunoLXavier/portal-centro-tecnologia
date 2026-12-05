<?php

/**
 * Bloco Pedidos, antes Participe (6.7, RF-40, RN-142): o texto do módulo, editável pela administração, os cartões dos
 * formulários, os mesmos da página Pedidos (RN-127, achado 98), e o e-mail do setor. Corrigir visitantes fica nos
 * pedidos e na Minha área (achado 97). Os cartões marcam o fim da ourela (7.4).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\CartoesDosPedidos;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \stdClass $module */

$email = htmlspecialchars((string) ComponentHelper::getParams('com_centro')->get('email_setor', ''));
$ligacao = '<a href="mailto:' . $email . '">' . $email . '</a>';
?>
<section class="bloco-participe" id="pedidos">
    <h2><?php echo Text::_('TPL_CENTRO_PARTICIPE_TITULO'); ?></h2>
    <p class="bloco-frase"><?php echo Text::_('TPL_CENTRO_PARTICIPE_FRASE'); ?></p>
    <div class="card card-body mb-2"><?php echo $module->content; ?></div>
    <div data-ourela-fim><?php echo CartoesDosPedidos::html(); ?></div>
    <?php if ($email !== '') : ?>
        <p class="small mt-2"><?php echo Text::sprintf('TPL_CENTRO_PARTICIPE_EMAIL', $ligacao); ?></p>
    <?php endif; ?>
</section>
