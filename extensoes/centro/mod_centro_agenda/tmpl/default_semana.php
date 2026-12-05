<?php

/**
 * Agenda da semana do módulo de agenda (RN-17, RN-20): um cartão por dia que o pedido toca. Com o título do módulo
 * oculto, ele aparece aqui como subtítulo do bloco de cima (RN-150).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\ItemDaAgenda;
use Firjan\Component\Centro\Site\Helper\CartaoDaAgenda;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \stdClass $module */
/** @var \Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AgendaPublica $agenda */
/** @var string $hoje */

?>
<?php if ((int) $module->showtitle === 0) : ?>
    <h3 class="h4"><?php echo htmlspecialchars((string) $module->title); ?></h3>
<?php endif; ?>
    <?php if ($agenda->visitas === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_AGENDA_SEMANA_VAZIA'); ?></p>
    <?php endif; ?>
    <?php foreach ($agenda->visitas as $item) : ?>
        <?php /** @var ItemDaAgenda $item */ ?>
        <?php [$visita, $pedaco] = [$item->visita, $item->pedaco]; ?>
        <?php if ($pedaco === null) {
            continue;
        } ?>
        <?php echo CartaoDaAgenda::html($item, $pedaco, $hoje); ?>
    <?php endforeach; ?>
