<?php

/**
 * Página inicial (item "Início"): desde o ADR 0010, os blocos, inclusive a agenda, são módulos da posição
 * "inicio" do tema (RN-149, RN-151); a view só dá o título da página.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Agenda\HtmlView $this */
?>
<h1 class="visually-hidden"><?php echo Text::_('COM_CENTRO_AGENDA_TITULO'); ?></h1>
