<?php

declare(strict_types=1);

namespace Blx\Component\Achados\Site\Controller;

use Blx\Component\Achados\Administrator\Controller\EntregaDaCaptura;
use Joomla\CMS\MVC\Controller\BaseController;

\defined('_JEXEC') or die;

/** Tarefa captura.exibir no site: o autor vê as próprias capturas (RN-ACH-12). */
final class CapturaController extends BaseController
{
    use EntregaDaCaptura;
}
