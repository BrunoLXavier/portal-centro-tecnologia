<?php

/**
 * Barra do painel, a mesma do site (RN-189): logo das opções do estilo, "Centro de Tecnologia · Administração", o
 * lugar do "Relatar achado", "Ver o site ↗" e "Minha área" (nome, Editar conta, Sair). Numa tela de edição, como o
 * menu do usuário do Joomla, nada leva para fora dela: o registro ficaria bloqueado para os outros.
 * No celular, o botão "Menu" abre o menu lateral (o mesmo botão do Atum).
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

\defined('_JEXEC') or die;

/** @var array{params: Registry, semSaida: bool, comMenu: bool, status: string, semLink?: bool} $displayData */

$usuario = Factory::getApplication()->getIdentity();
$opcoes = $displayData['params'];
$semSaida = $displayData['semSaida'];
$logo = (string) $opcoes->get('logoBrandSmall', '');
$imagem = $logo === '' ? '' : HTMLHelper::_('cleanImageURL', $logo)->url;
// Arquivo do site vem relativo à raiz; endereço com esquema (https:, data:) fica como está.
if ($imagem !== '' && !preg_match('~^[a-z][a-z0-9+.-]*:~i', $imagem)) {
    $imagem = Uri::root(true) . '/' . ltrim($imagem, '/');
}
$alt = htmlspecialchars((string) $opcoes->get('logoBrandSmallAlt', ''), ENT_COMPAT, 'UTF-8');
$conta = 'index.php?option=com_users&task=user.edit&id=' . (int) $usuario->id
    . '&return=' . base64_encode((string) Uri::getInstance()) . '#attrib-user_details';
$sair = 'index.php?option=com_login&task=logout&' . Session::getFormToken() . '=1';
$marca = '<span class="centro-barra__nome">' . Text::_('TPL_ATUM_CENTRO_NOME')
    . ' <span>· ' . Text::_('TPL_ATUM_CENTRO_ADMINISTRACAO') . '</span></span>';
if ($imagem !== '') {
    $marca = '<img class="centro-barra__logo" src="' . htmlspecialchars($imagem) . '" alt="' . $alt . '">' . $marca;
}
?>
<header id="header" class="centro-barra">
    <?php if ($displayData['comMenu']) : ?>
        <button class="centro-barra__menu collapsed" type="button" data-bs-toggle="collapse"
            data-bs-target="#sidebar-wrapper" aria-controls="sidebar-wrapper" aria-expanded="false">
            <?php echo Text::_('TPL_ATUM_CENTRO_MENU'); ?></button>
    <?php endif; ?>
    <?php // .header-title e .header-items (no status) são lidos pelo template.js do Atum, que para sem eles. ?>
    <div class="header-title centro-barra__titulo">
        <?php // Como no Atum, sem link para a própria página no painel de controle (acessibilidade). ?>
        <?php if ($semSaida || !empty($displayData['semLink'])) : ?>
            <span class="centro-barra__marca"><?php echo $marca; ?></span>
        <?php else : ?>
            <a class="centro-barra__marca" href="<?php echo Route::_('index.php'); ?>"><?php echo $marca; ?></a>
        <?php endif; ?>
    </div>
    <div class="centro-barra__direita">
        <?php echo $displayData['status']; ?>
        <?php // Lugar do botão "Relatar achado" do plg_system_achados. ?>
        <span class="centro-barra__achados" data-achados-lugar></span>
        <?php if (!$semSaida) : ?>
            <a class="centro-barra__site" href="<?php echo htmlspecialchars(Uri::root(), ENT_QUOTES, 'UTF-8'); ?>"
                target="_blank" rel="noopener">
                <?php echo Text::_('TPL_ATUM_CENTRO_VER_SITE'); ?></a>
            <details class="centro-barra__area">
                <summary><?php echo Text::_('TPL_ATUM_CENTRO_MINHA_AREA'); ?></summary>
                <div class="centro-barra__lista">
                    <div class="centro-barra__pessoa" data-captura="ocultar">
                        <?php echo htmlspecialchars((string) $usuario->name); ?></div>
                    <a href="<?php echo Route::_($conta); ?>"><?php echo Text::_('TPL_ATUM_CENTRO_EDITAR_CONTA'); ?></a>
                    <a href="<?php echo Route::_($sair); ?>"><?php echo Text::_('TPL_ATUM_CENTRO_SAIR'); ?></a>
                </div>
            </details>
        <?php endif; ?>
    </div>
</header>
