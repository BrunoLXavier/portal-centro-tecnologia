<?php

/** Tela 18: sem formulário, porque o site não envia e-mail (RN-51). */

declare(strict_types=1);

use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

echo LayoutHelper::render('centro.senha_esquecida');
