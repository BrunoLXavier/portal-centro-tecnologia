<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Site\Helper;

use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Authentication\Authentication;
use Joomla\CMS\Authentication\AuthenticationResponse;
use Joomla\CMS\Event\User\AfterLoginEvent;
use Joomla\CMS\Event\User\LoginEvent;
use Joomla\CMS\Event\User\LoginFailureEvent;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\User\User;

\defined('_JEXEC') or die;

/**
 * Abre a sessão do site para a conta que a Microsoft confirmou (RN-175), como faz o plugin de chaves de acesso do
 * Joomla: sem senha, mas pelos mesmos eventos dos plugins de usuário, que podem recusar a entrada.
 */
final class EntradaNaSessao
{
    public const TIPO = 'Microsoft';

    public static function abrir(CMSApplication $aplicacao, int $conta, bool $lembrar = false): bool
    {
        $usuario = new User($conta);
        if ((int) $usuario->id !== $conta || (int) $usuario->block === 1 || !empty($usuario->activation)) {
            return false;
        }
        class_exists(Authentication::class, true);
        $resposta = new AuthenticationResponse();
        $resposta->type = self::TIPO;
        $resposta->username = $usuario->username;
        $resposta->fullname = $usuario->name;
        $resposta->email = $usuario->email;
        $resposta->language = (string) $usuario->getParam('language');
        $resposta->error_message = '';
        $opcoes = ['remember' => $lembrar, 'action' => 'core.login.site'];
        $despachante = $aplicacao->getDispatcher();
        PluginHelper::importPlugin('user', null, true, $despachante);
        $entrada = new LoginEvent('onUserLogin', ['options' => $opcoes, 'subject' => (array) $resposta]);
        $despachante->dispatch('onUserLogin', $entrada);
        if (in_array(false, $entrada['result'] ?? [], true)) {
            $dados = ['options' => $opcoes, 'subject' => (array) $resposta];
            $despachante->dispatch('onUserLoginFailure', new LoginFailureEvent('onUserLoginFailure', $dados));

            return false;
        }
        $aplicacao->getSession()->set('user', $usuario);
        $opcoes['user'] = $usuario;
        $opcoes['responseType'] = self::TIPO;
        // RN-197: o cookie do "Permanecer conectado" nasce no onUserAfterLogin do plugin de autenticação por cookie.
        PluginHelper::importPlugin('authentication', null, true, $despachante);
        $depois = new AfterLoginEvent('onUserAfterLogin', ['options' => $opcoes, 'subject' => (array) $resposta]);
        $despachante->dispatch('onUserAfterLogin', $depois);

        return true;
    }
}
