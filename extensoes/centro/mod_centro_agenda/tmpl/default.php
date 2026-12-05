<?php

/**
 * Módulo "Centro - Agenda" (RN-151): "Hoje" desenha o cartão "Agora / A seguir" (RN-19); "Semana", os cartões da
 * agenda da semana (RN-17, RN-20). Título e frase do bloco vêm do estilo "bloco" do tema (RN-150); com o título
 * oculto, a semana mostra o título do módulo como subtítulo do bloco de cima. Só VisitaPublica chega aqui (RN-18).
 */

declare(strict_types=1);

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \stdClass $module */
/** @var \Joomla\Registry\Registry $params */
/** @var \Firjan\Component\Centro\Administrator\Aplicacao\Visitas\AgendaPublica $agenda */

$hoje = $agenda->agora->format('Y-m-d');
$parte = $params->get('mostrar', 'hoje') === 'semana' ? 'semana' : 'hoje';
?>
<div class="centro-agenda centro-agenda--<?php echo $parte; ?>">
    <?php require ModuleHelper::getLayoutPath('mod_centro_agenda', 'default_' . $parte); ?>
    <?php // RN-94 (achado 89): o botão no fim da agenda leva à agenda completa. ?>
    <?php if ((bool) $params->get('agenda_completa', 0)) : ?>
        <a class="btn btn-outline-primary w-100 mt-1 centro-agenda__completa"
            href="<?php echo Route::_('index.php?option=com_centro&view=agendacompleta'); ?>">
            <?php echo Text::_('COM_CENTRO_AGENDA_VER_COMPLETA'); ?></a>
    <?php endif; ?>
</div>
