<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

final class VisitaController extends FormController
{
    /** @var string */
    protected $view_list = 'visitas';

    /** @param array<string, mixed> $data */
    protected function allowAdd($data = []): bool
    {
        return $this->podeGerir();
    }

    /** @param array<string, mixed> $data */
    protected function allowEdit($data = [], $key = 'id'): bool
    {
        return $this->podeGerir();
    }

    private function podeGerir(): bool
    {
        return $this->app->getIdentity()?->authorise('centro.visitas.gerir', 'com_centro') ?? false;
    }
}
