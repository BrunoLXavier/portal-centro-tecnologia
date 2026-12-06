<?php

declare(strict_types=1);

namespace Firjan\Plugin\System\Centro\Extension;

use Firjan\Component\Centro\Administrator\Helper\PermissoesDasTelas;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Event\Menu\PreprocessMenuItemsEvent;
use Joomla\CMS\Menu\AdministratorMenuItem;
use Joomla\CMS\Menu\MenuItem;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Table\Extension;
use Joomla\CMS\User\User;
use Joomla\Event\SubscriberInterface;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * RF-15: no menu do painel, cada item do Centro aparece só para quem pode abrir a tela dele. O Joomla confere só o
 * acesso ao componente; sem isto, o grupo Manutenção veria Visitas, Listas e o resto, e receberia 403 ao clicar.
 * O grupo que fica sem item o próprio Joomla tira (RN-162). Quem abre o painel cai na página Início do Centro
 * (RN-163, ADR 0012). As Opções do Joomla para o Centro têm só as permissões (RN-170): salvar ali mantém as opções
 * de cada tela.
 */
final class MenuDoPainel extends CMSPlugin implements SubscriberInterface
{
    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [
            'onPreprocessMenuItems' => 'filtrar',
            'onAfterRoute' => 'levarAoInicio',
            'onExtensionBeforeSave' => 'manterOpcoes',
        ];
    }

    /** O com_config grava só o formulário dele, hoje só as permissões: sem isto, apagaria as opções das telas. */
    public function manterOpcoes(BeforeSaveEvent $evento): void
    {
        $tabela = $evento->getItem();
        if (
            $evento->getContext() !== 'com_config.component' || !$tabela instanceof Extension
            || $tabela->element !== 'com_centro'
        ) {
            return;
        }
        $opcoes = clone ComponentHelper::getParams('com_centro');
        $opcoes->merge(new Registry($tabela->params));
        $tabela->params = $opcoes->toString();
    }

    public function filtrar(PreprocessMenuItemsEvent $evento): void
    {
        $usuario = $this->getApplication()?->getIdentity();
        if ($evento->getContext() !== 'com_menus.administrator.module' || !$usuario instanceof User) {
            return;
        }
        $visiveis = [];
        foreach ($evento->getItems() as $item) {
            if (self::visivel($item, $usuario)) {
                self::mostrarContagem($item);
                $visiveis[] = $item;
            } elseif ($item instanceof AdministratorMenuItem) {
                // O menu se desenha pela árvore: tirar só da lista do evento deixaria o item na tela.
                $item->getParent()->removeChild($item);
            }
        }
        $evento->setArgument('subject', $visiveis);
    }

    /**
     * O painel sem componente, ou o painel padrão do Joomla, leva à página Início de quem entra no Centro. O
     * superusuário vai só na primeira vez da sessão: depois, "Home Dashboard", no menu do Joomla, abre o do Joomla.
     */
    public function levarAoInicio(): void
    {
        $aplicacao = $this->getApplication();
        if (!$aplicacao instanceof CMSApplication || !$aplicacao->isClient('administrator')) {
            return;
        }
        $entrada = $aplicacao->getInput();
        $opcao = $entrada->getCmd('option', '');
        $painelDoJoomla = $opcao === 'com_cpanel' && $entrada->getCmd('dashboard', '') === ''
            && \in_array($entrada->getCmd('view', 'cpanel'), ['', 'cpanel'], true);
        $usuario = $aplicacao->getIdentity();
        if (
            !($opcao === '' || $painelDoJoomla) || $entrada->getCmd('task', '') !== ''
            || $entrada->getMethod() !== 'GET' || !$usuario instanceof User || $usuario->guest
            || !$usuario->authorise('core.login.admin') || !$usuario->authorise('core.manage', 'com_centro')
        ) {
            return;
        }
        $sessao = $aplicacao->getSession();
        if ($usuario->authorise('core.admin') && $sessao->get('centro.inicio.visto', false)) {
            return;
        }
        $sessao->set('centro.inicio.visto', true);
        $aplicacao->redirect(Route::_('index.php?option=com_centro&view=inicio', false));
    }

    /**
     * O leiaute do mod_menu só desenha o número do "ajax-badge" (RN-162) nos itens com destino; "_self" abre na
     * mesma aba, como os outros.
     */
    private static function mostrarContagem(MenuItem $item): void
    {
        if ($item instanceof AdministratorMenuItem && $item->getParams()->get('ajax-badge') && empty($item->target)) {
            $item->target = '_self';
        }
    }

    private static function visivel(MenuItem $item, User $usuario): bool
    {
        if (!$item instanceof AdministratorMenuItem || $item->element !== 'com_centro') {
            return true;
        }
        parse_str((string) parse_url((string) $item->link, PHP_URL_QUERY), $consulta);
        $tela = $consulta['view'] ?? '';

        return !is_string($tela) || $tela === '' || PermissoesDasTelas::podeVer($usuario, $tela);
    }
}
