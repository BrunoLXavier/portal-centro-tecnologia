<?php

declare(strict_types=1);

namespace Firjan\Plugin\System\Centro\Extension;

use Firjan\Component\Centro\Administrator\Helper\EmailDaFirjanNoPerfil;
use Firjan\Component\Centro\Administrator\Helper\MenuDoSuperusuario;
use Firjan\Component\Centro\Administrator\Helper\PermissoesDasTelas;
use Firjan\Component\Centro\Administrator\Helper\SenhaDaFirjan;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Event\Module\AfterModuleListEvent;
use Joomla\CMS\Event\Menu\PreprocessMenuItemsEvent;
use Joomla\CMS\Menu\AdministratorMenuItem;
use Joomla\CMS\Menu\MenuItem;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Table\Extension;
use Joomla\CMS\User\User;
use Joomla\Event\SubscriberInterface;
use Joomla\Input\Input;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/**
 * RF-15: no menu do painel, cada item do Centro aparece só para quem pode abrir a tela dele. O Joomla confere só o
 * acesso ao componente; sem isto, o grupo Manutenção veria Visitas, Listas e o resto, e receberia 403 ao clicar.
 * O grupo que fica sem item o próprio Joomla tira (RN-162). Quem abre o painel cai na página Início do Centro
 * (RN-163, ADR 0012). O superusuário vê um menu por vez, o do Centro ou o do Joomla, com o botão para trocar
 * (RN-162, chamado 117). As Opções do Joomla para o Centro têm só as permissões (RN-170): salvar ali mantém as
 * opções de cada tela. No site, com a entrada pela Microsoft ligada, recusa a senha de conta @firjan.com.br (RN-176),
 * e o perfil não aceita um e-mail @firjan.com.br novo (RN-202).
 */
final class MenuDoPainel extends CMSPlugin implements SubscriberInterface
{
    /** Ficha (componente.tela) e a lista de onde ela abre, no endereço do item de menu. */
    private const LISTA_DA_FICHA = [
        'com_centro.manutencao' => 'com_centro&view=manutencoes',
        'com_centro.acesso' => 'com_centro&view=acessos',
        'com_centro.administrativo' => 'com_centro&view=administrativos',
        'com_centro.noticiaenviada' => 'com_centro&view=noticiasenviadas',
        'com_centro.formulario' => 'com_centro&view=formularios',
        'com_centro.modelo' => 'com_centro&view=modelos',
        'com_achados.achado' => 'com_achados&view=achados',
    ];

    /** @return array<string, string> */
    public static function getSubscribedEvents(): array
    {
        return [
            'onPreprocessMenuItems' => 'filtrar',
            'onAfterRoute' => 'depoisDaRota',
            'onExtensionBeforeSave' => 'manterOpcoes',
            'onAfterModuleList' => 'umMenuSo',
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

    /**
     * Para o superusuário, tira o módulo do menu que ele não escolheu e põe o botão "Centro | Joomla" no alto. O
     * menu do Centro é o módulo apontado para o tipo "painel-do-centro"; o do Joomla, o que mostra todos os menus.
     */
    public function umMenuSo(AfterModuleListEvent $evento): void
    {
        $aplicacao = $this->getApplication();
        $usuario = $aplicacao?->getIdentity();
        if (
            !$aplicacao instanceof CMSApplication || !$aplicacao->isClient('administrator')
            || !$usuario instanceof User || !MenuDoSuperusuario::eSuperusuario($usuario)
        ) {
            return;
        }
        $escolha = MenuDoSuperusuario::escolha($usuario);
        $modulos = [];
        $tirou = false;
        foreach ($evento->getModules() as $modulo) {
            $menu = MenuDoSuperusuario::menuDoModulo($modulo);
            if ($menu !== null && $menu !== $escolha) {
                $tirou = true;
                continue;
            }
            $modulos[] = $modulo;
        }
        if ($tirou) {
            $aplicacao->getLanguage()->load('com_centro', JPATH_ADMINISTRATOR . '/components/com_centro');
            array_unshift($modulos, self::moduloDoBotao(MenuDoSuperusuario::botao($escolha)));
        }
        $evento->updateModules($modulos);
    }

    private static function moduloDoBotao(string $html): \stdClass
    {
        $modulo = new \stdClass();
        $modulo->id = 0;
        $modulo->title = '';
        $modulo->module = 'mod_custom';
        $modulo->name = 'custom';
        $modulo->position = 'menu';
        $modulo->content = $html;
        $modulo->showtitle = 0;
        $modulo->params = '{"prepare_content":0,"layout":"_:default","moduleclass_sfx":"","cache":0}';
        $modulo->menuid = 0;
        $modulo->style = 'none';

        return $modulo;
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
        self::marcarListaDaFicha($visiveis, $this->getApplication()?->getInput());
        $evento->setArgument('subject', $visiveis);
    }

    /**
     * RN-191: numa ficha, o menu marca a lista de onde ela abre. O Joomla marca só o item cujo endereço começa o da
     * tela; o da ficha (view=manutencao&id=…) não começa pelo da lista (view=manutencoes).
     *
     * @param list<MenuItem> $itens
     */
    private static function marcarListaDaFicha(array $itens, ?Input $entrada): void
    {
        $tela = ($entrada?->getCmd('option', '') ?? '') . '.' . ($entrada?->getCmd('view', '') ?? '');
        $lista = self::LISTA_DA_FICHA[$tela] ?? null;
        if ($lista === null) {
            return;
        }
        foreach ($itens as $item) {
            if ($item instanceof AdministratorMenuItem && $item->link === 'index.php?option=' . $lista) {
                for ($no = $item; $no instanceof AdministratorMenuItem; $no = $no->getParent()) {
                    // O CssMenu do Joomla lê esta propriedade dinâmica, a mesma que ele próprio grava.
                    $no->active = true; // @phpstan-ignore property.notFound
                }
            }
        }
    }

    /**
     * O painel sem componente, ou o painel padrão do Joomla, leva à página Início de quem entra no Centro. O
     * superusuário vai só com o menu do Centro escolhido e só na primeira vez da sessão.
     */
    public function depoisDaRota(): void
    {
        $aplicacao = $this->getApplication();
        if ($aplicacao instanceof CMSApplication) {
            SenhaDaFirjan::recusarSeFor($aplicacao);
            EmailDaFirjanNoPerfil::recusarSeFor($aplicacao);
        }
        $this->levarAoInicio();
    }

    private function levarAoInicio(): void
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
        if (
            MenuDoSuperusuario::eSuperusuario($usuario)
            && (MenuDoSuperusuario::escolha($usuario) === MenuDoSuperusuario::JOOMLA
            || $sessao->get('centro.inicio.visto', false))
        ) {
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
