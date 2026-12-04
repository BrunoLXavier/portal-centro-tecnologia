<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;

\defined('_JEXEC') or die;

final class VisitaController extends FormController
{
    /** @var string */
    protected $view_list = 'visitas';

    /**
     * RN-49, RF-13: entrega o documento do evento só a quem administra o componente; ele não tem endereço público.
     * O navegador recebe o arquivo para salvar, com o tipo conferido no envio, sem tentar adivinhar outro.
     */
    public function documento(): void
    {
        $this->checkToken('get');
        if (!($this->app->getIdentity()?->authorise('core.manage', 'com_centro') ?? false)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $anexos = CentroComponent::instancia()->anexosDoPedido();
        $documento = $anexos->abrir($this->input->getInt('id'));
        $caminho = $documento === null ? '' : $anexos->caminho($documento);
        if ($documento === null || !is_file($caminho) || !$this->app instanceof CMSApplication) {
            throw new \RuntimeException(Text::_('COM_CENTRO_DOCUMENTO_NAO_ENCONTRADO'), 404);
        }
        $nome = rawurlencode($documento->nomeOriginal);
        $this->app->setHeader('Content-Type', $documento->tipo, true);
        $this->app->setHeader('Content-Length', (string) filesize($caminho), true);
        $this->app->setHeader('Content-Disposition', "attachment; filename*=UTF-8''{$nome}", true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $this->app->sendHeaders();
        readfile($caminho);
        $this->app->close();
    }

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
