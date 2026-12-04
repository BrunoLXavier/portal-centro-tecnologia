<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/** Tela 31: transformar a notícia enviada em artigo ou descartá-la, com o token CSRF do Joomla. */
final class NoticiaenviadaController extends BaseController
{
    public function transformar(): void
    {
        $this->checkToken();
        $id = $this->input->getInt('id');
        $this->exigirPermissao();
        try {
            $artigo = $this->modelo()->transformar($id);
        } catch (RuntimeException $erro) {
            $this->voltar($id, $erro->getMessage(), 'error');

            return;
        }
        $this->setRedirect(
            Route::_('index.php?option=com_content&task=article.edit&id=' . $artigo, false),
            Text::_('COM_CENTRO_NOTICIA_TRANSFORMADA')
        );
    }

    public function descartar(): void
    {
        $this->checkToken();
        $id = $this->input->getInt('id');
        $this->exigirPermissao();
        try {
            $this->modelo()->descartar($id, $this->input->getInt('motivo_id'));
        } catch (RuntimeException $erro) {
            $this->voltar($id, $erro->getMessage(), 'error');

            return;
        }
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=noticiasenviadas', false),
            Text::_('COM_CENTRO_NOTICIA_DESCARTADA')
        );
    }

    private function exigirPermissao(): void
    {
        if (!($this->app->getIdentity()?->authorise('core.create', 'com_content') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    private function modelo(): NoticiaenviadaModel
    {
        $modelo = $this->getModel('Noticiaenviada', 'Administrator');
        if (!$modelo instanceof NoticiaenviadaModel) {
            throw new RuntimeException('Modelo da notícia enviada ausente.');
        }

        return $modelo;
    }

    private function voltar(int $id, string $mensagem, string $tipo): void
    {
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=noticiaenviada&id=' . $id, false),
            $mensagem,
            $tipo
        );
    }
}
