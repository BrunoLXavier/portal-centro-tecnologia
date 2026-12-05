<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/** Excluir coordenações pelos recursos nativos do Joomla (RF-70). */
final class CoordenacoesController extends AdminController
{
    /** @var string */
    protected $text_prefix = 'COM_CENTRO_COORDENACOES';

    /** @param array<string, mixed> $config */
    public function getModel(
        $name = 'Coordenacao',
        $prefix = 'Administrator',
        $config = ['ignore_request' => true]
    ): BaseDatabaseModel {
        return parent::getModel($name, $prefix, $config);
    }
}
