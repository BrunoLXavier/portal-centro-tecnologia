<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Administrator\Controller;

use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

/** Tarefa captura.exibir no painel. */
final class CapturaController extends BaseController
{
    use EntregaDaCaptura;
}
