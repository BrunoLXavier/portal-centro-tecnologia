<?php

declare(strict_types=1);

namespace Firjan\Module\CentroAgenda\Site\Dispatcher;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;

\defined('_JEXEC') or die;

/**
 * Módulo "Centro - Agenda" (RN-151, chamado 109): o cartão "Agora / A seguir" ou a agenda da semana, com a mesma
 * consulta da agenda pública (RN-17 a RN-20). Os textos são os do site do com_centro.
 */
final class Dispatcher extends AbstractModuleDispatcher
{
    /** @return array<string, mixed>|false */
    protected function getLayoutData(): array|false
    {
        if (!ComponentHelper::isEnabled('com_centro')) {
            return false;
        }
        $this->app->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $dados = parent::getLayoutData();
        $dados['agenda'] = CentroComponent::instancia()->consultarAgendaPublica()->executar();

        return $dados;
    }
}
