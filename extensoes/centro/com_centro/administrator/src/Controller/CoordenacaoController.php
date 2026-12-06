<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

/** Coordenações (RF-70): quem gere as listas gere também unidades, coordenações e gestores. */
final class CoordenacaoController extends FormController
{
    use LevaUnidadeECoordenacao;

    /** @var string */
    protected $view_list = 'equipes';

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
        return $this->app->getIdentity()?->authorise('centro.listas.gerir', 'com_centro') ?? false;
    }
}
