<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\VisitanteAvulso;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RN-103 e RF-58: grava o visitante avulso, só para quem vê a lista da recepção, com o token CSRF do Joomla. Ao
 * gravar, volta à lista do dia do avulso; com erro, volta ao formulário sem o CPF digitado.
 */
final class VisitanteavulsoController extends BaseController
{
    public const ESTADO = 'com_centro.visitanteavulso.formulario';

    public function salvar(): void
    {
        $this->checkToken();
        if (!($this->app->getIdentity()?->authorise('centro.visitantes.ver', 'com_centro') ?? false)) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $campos = $this->input->post->get('jform', [], 'array');
        $campos = is_array($campos) ? $campos : [];
        $visitantes = CentroComponent::instancia()->visitantes();
        $visitante = VisitanteAvulso::doFormulario($campos);
        $erros = $visitantes->cadastrarAvulso()->executar($visitante, $visitantes->relogio()->agora());
        if ($erros !== []) {
            unset($campos['cpf']);
            $this->aplicacao()->setUserState(self::ESTADO, ['dados' => $campos, 'erros' => $erros]);
            $this->setRedirect(
                Route::_('index.php?option=com_centro&view=visitanteavulso', false),
                Text::_('COM_CENTRO_VISITANTES_REVISE'),
                'error'
            );

            return;
        }
        $dia = $visitante->quando?->format('Y-m-d') ?? '';
        $this->setRedirect(
            Route::_('index.php?option=com_centro&view=visitantesdodia&dia=' . $dia, false),
            Text::_('COM_CENTRO_VISITANTES_AVULSO_GRAVADO')
        );
    }

    private function aplicacao(): CMSApplication
    {
        if (!$this->app instanceof CMSApplication) {
            throw new RuntimeException('Só no painel.');
        }

        return $this->app;
    }
}
