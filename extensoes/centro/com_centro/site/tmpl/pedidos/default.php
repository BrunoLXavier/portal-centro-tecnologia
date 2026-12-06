<?php

/** Página Pedidos (RF-69): título, a linha de ajuda e os cartões dos formulários (RN-126). */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\CartoesDosPedidos;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

?>
<div class="centro-pedidos">
    <h1><?php echo Text::_('COM_CENTRO_PEDIDOS_TITULO'); ?></h1>
    <p class="lead"><?php echo Text::_('COM_CENTRO_PEDIDOS_INTRO'); ?></p>
    <?php echo CartoesDosPedidos::html(true); ?>
</div>
