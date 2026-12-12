<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Helper;

use Firjan\Component\Centro\Administrator\Dominio\Contas\ContaDaFirjan;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/**
 * RN-202: no perfil do site, ninguém põe na própria conta um e-mail @firjan.com.br que ela ainda não tem. Sem isto,
 * o dono de uma conta local trocaria o e-mail pelo de um colega e, na primeira entrada do colega pela Microsoft, a
 * conta dele seria ligada a ela (RN-175). Só a administração, pelo painel, grava esse e-mail numa conta.
 */
final class EmailDaFirjanNoPerfil
{
    public static function recusarSeFor(CMSApplication $aplicacao): void
    {
        $entrada = $aplicacao->getInput();
        if (
            !$aplicacao->isClient('site') || $entrada->getMethod() !== 'POST'
            || $entrada->getCmd('option', '') !== 'com_users' || $entrada->getCmd('task', '') !== 'profile.save'
        ) {
            return;
        }
        $dados = $entrada->post->get('jform', [], 'array');
        $novo = mb_strtolower(trim((string) ($dados['email1'] ?? '')));
        $atual = mb_strtolower(trim((string) $aplicacao->getIdentity()?->email));
        if ($novo === $atual || !ContaDaFirjan::eEmailDaFirjan($novo)) {
            return;
        }
        $aplicacao->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
        $aplicacao->enqueueMessage(Text::_('COM_CENTRO_PERFIL_EMAIL_DA_FIRJAN'), 'error');
        $aplicacao->redirect(Route::_('index.php?option=com_users&view=profile&layout=edit', false));
    }
}
