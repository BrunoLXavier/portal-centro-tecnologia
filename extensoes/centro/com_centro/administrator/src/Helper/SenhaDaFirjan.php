<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Contas\ContaDaFirjan;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\Database\DatabaseInterface;

\defined('_JEXEC') or die;

/**
 * RN-176: com a entrada pela Microsoft ligada, conta de e-mail @firjan.com.br não entra no site com usuário e senha;
 * volta à tela Entrar com o aviso. O painel não muda (3B). Sem as variáveis do Entra, nada muda (RN-173).
 */
final class SenhaDaFirjan
{
    public static function recusarSeFor(CMSApplication $aplicacao): void
    {
        $entrada = $aplicacao->getInput();
        if (
            !$aplicacao->isClient('site') || $entrada->getMethod() !== 'POST'
            || $entrada->getCmd('option', '') !== 'com_users' || $entrada->getCmd('task', '') !== 'user.login'
            || !CentroComponent::instancia()->contas()->provedor()->configurado()
        ) {
            return;
        }
        $usuario = (string) $entrada->post->get('username', '', 'USERNAME');
        if (!ContaDaFirjan::eEmailDaFirjan(self::emailDoUsuario($usuario))) {
            return;
        }
        // A tela Entrar volta com o bloco de senha aberto e o usuário preenchido (mockup, tela 3).
        $aplicacao->setUserState('users.login.form.data', ['username' => $usuario]);
        $aplicacao->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $aplicacao->enqueueMessage(Text::_('COM_CENTRO_MICROSOFT_SENHA'), 'warning');
        $aplicacao->redirect(Route::_('index.php?option=com_users&view=login', false));
    }

    private static function emailDoUsuario(string $usuario): string
    {
        if ($usuario === '') {
            return '';
        }
        $banco = Factory::getContainer()->get(DatabaseInterface::class);
        $consulta = $banco->getQuery(true)->select($banco->quoteName('email'))->from('#__users')
            ->where($banco->quoteName('username') . ' = :usuario')->bind(':usuario', $usuario);

        return (string) $banco->setQuery($consulta)->loadResult();
    }
}
