<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Joomla\CMS\MVC\Controller\AdminController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

\defined('_JEXEC') or die;

/** Ativar, desativar, excluir e ordenar por arrastar, pelos recursos nativos do Joomla. */
final class OpcoesController extends AdminController
{
    /** @var string */
    protected $text_prefix = 'COM_CENTRO_OPCOES';

    /** @param array<string, mixed> $config */
    public function getModel(
        $name = 'Opcao',
        $prefix = 'Administrator',
        $config = ['ignore_request' => true]
    ): BaseDatabaseModel {
        return parent::getModel($name, $prefix, $config);
    }
}
