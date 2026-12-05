<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-91 e RF-56 (tela 10 do mockup da fase 3): muda o estado de um pedido de acesso e entrega os arquivos do de
 * acordo, só ao grupo Segurança, com o token CSRF do Joomla.
 */
final class AcessoController extends BaseController
{
    public function mudar(): void
    {
        $this->checkToken();
        $this->exigir('centro.acesso.estado');
        $numero = $this->input->getInt('id', 0);
        $erro = CentroComponent::instancia()->acesso()->mudarEstado()->executar(
            $numero,
            $this->input->getCmd('estado', ''),
            $this->input->getString('motivo', '')
        );
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=acesso&id=' . $numero, false),
            $erro ?? Text::_('COM_CENTRO_MANUTENCAO_ESTADO_GRAVADO'),
            $erro === null ? 'message' : 'error'
        );
    }

    public function arquivo(): void
    {
        $this->checkToken('get');
        $this->exigir('centro.acesso.decifrar');
        $arquivos = CentroComponent::instancia()->acesso()->guarda()->arquivos;
        $documento = $arquivos->abrir($this->input->getInt('id', 0));
        $caminho = $documento === null ? '' : $arquivos->caminho($documento);
        if ($documento === null || !is_file($caminho) || !$this->app instanceof CMSApplication) {
            throw new RuntimeException(Text::_('COM_CENTRO_DOCUMENTO_NAO_ENCONTRADO'), 404);
        }
        $nome = rawurlencode($documento->nomeOriginal);
        $this->app->setHeader('Content-Type', $documento->tipo, true);
        $this->app->setHeader('Content-Length', (string) filesize($caminho), true);
        $this->app->setHeader('Content-Disposition', "attachment; filename*=UTF-8''{$nome}", true);
        $this->app->setHeader('X-Content-Type-Options', 'nosniff', true);
        $this->app->setHeader('Cache-Control', 'no-store', true);
        $this->app->sendHeaders();
        readfile($caminho);
        $this->app->close();
    }

    private function exigir(string $acao): void
    {
        if (!($this->app->getIdentity()?->authorise($acao, 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }
}
