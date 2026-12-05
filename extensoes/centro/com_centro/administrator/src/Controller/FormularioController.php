<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Controller;

use DateTimeImmutable;
use DateTimeZone;
use Firjan\Component\Centro\Administrator\Aplicacao\Formularios\AjustesDaTela;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use RuntimeException;

\defined('_JEXEC') or die;

/**
 * RF-63: grava a configuração de um formulário, só para quem a configura, com o token CSRF do Joomla. Com qualquer
 * erro, nada é gravado e a tela volta com as mensagens (foco 2 do plano).
 */
final class FormularioController extends BaseController
{
    public const ERROS = 'com_centro.formulario.erros';

    public function salvar(): void
    {
        $this->gravar(false);
    }

    public function salvarEFechar(): void
    {
        $this->gravar(true);
    }

    private function gravar(bool $fechar): void
    {
        $this->checkToken();
        $usuario = $this->app->getIdentity();
        if ($usuario === null || !$usuario->authorise('centro.formularios.gerir', 'com_centro')) {
            throw new RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        $formulario = $this->input->post->getCmd('formulario', '');
        $tela = new AjustesDaTela(new DateTimeImmutable('now', new DateTimeZone('UTC')), (int) $usuario->id);
        $ajustes = $tela->ler(
            (array) $this->input->post->get('campos', [], 'array'),
            (array) $this->input->post->get('blocos', [], 'array')
        );
        $textos = $tela->textos((array) $this->input->post->get('textos', [], 'array'));
        $erros = (CentroComponent::instancia()->formularios()->salvar())($formulario, $ajustes, $textos);
        $tela = 'index.php?option=com_centro&view=formulario&formulario=' . $formulario;
        if ($erros !== []) {
            if ($this->app instanceof CMSApplication) {
                $this->app->setUserState(self::ERROS, $erros);
            }
            $this->setRedirect(Route::_($tela, false), Text::_('COM_CENTRO_FORMULARIOS_NAO_GRAVADO'), 'error');

            return;
        }
        $destino = $fechar ? 'index.php?option=com_centro&view=formularios' : $tela;
        $this->setRedirect(Route::_($destino, false), Text::_('COM_CENTRO_FORMULARIOS_GRAVADO'));
    }
}
