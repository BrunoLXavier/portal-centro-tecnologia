<?php

/** A visão de semana da agenda completa (RN-94, tela 2): cada dia com os cartões da agenda, ou "Nenhum pedido". */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\CartaoDaAgenda;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Agendacompleta\HtmlView $this */
?>
<?php foreach ($this->porDia as $dia => $itens) : ?>
    <section class="centro-agenda-completa__dia<?php echo $dia === $this->hoje ? ' is-hoje' : ''; ?>">
        <h3 class="h6"><?php echo $this->escape(Formato::dia($dia)); ?></h3>
        <?php if ($itens === []) : ?>
            <p class="small"><?php echo Text::_('COM_CENTRO_AGENDA_DIA_VAZIO'); ?></p>
        <?php endif; ?>
        <?php foreach ($itens as $item) : ?>
            <?php if ($item->pedaco !== null) : ?>
                <?php echo CartaoDaAgenda::html($item, $item->pedaco, $this->hoje); ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>
<?php endforeach; ?>
