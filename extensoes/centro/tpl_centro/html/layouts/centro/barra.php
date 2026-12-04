<?php

/**
 * Barra superior escura (especificação, 7.8; achados 9 e 10, mockup 2026-12-04-barra-e-logos): logo das opções do
 * tema, "Relatar achado" e "Minha área" (Minhas visitas, Minhas pautas, Meus achados, Minha conta, Sair) para quem
 * entrou; só "Entrar" para quem não entrou, porque o logo já leva ao início (chamado 37). Com senha provisória,
 * só "Sair" (tela 19).
 */

declare(strict_types=1);

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var array{logo?: string, logoAlt?: string, nome?: string} $displayData */

$usuario = Factory::getApplication()->getIdentity();
$entrou = $usuario !== null && !$usuario->guest;
$senhaProvisoria = $entrou && (bool) $usuario->requireReset;
$logo = (string) ($displayData['logo'] ?? '');
$nome = (string) ($displayData['nome'] ?? Text::_('TPL_CENTRO_SITE'));
$imagem = $logo === '' ? '' : HTMLHelper::_('cleanImageURL', $logo)->url;
$envios = Route::_('index.php?option=com_centro&view=meusenvios');
$area = array_filter([
    'TPL_CENTRO_MINHAS_VISITAS' => $envios . '#visitas',
    'TPL_CENTRO_MINHAS_PAUTAS' => $envios . '#noticias',
    'TPL_CENTRO_MEUS_ACHADOS' => ComponentHelper::isEnabled('com_achados')
        ? Route::_('index.php?option=com_achados&view=meusachados') : '',
    'TPL_CENTRO_MINHA_CONTA' => Route::_('index.php?option=com_users&view=profile'),
]);
$sair = static fn (string $classe): string => '<form action="' . Route::_('index.php?option=com_users&task=user.logout')
    . '" method="post"><button type="submit" class="' . $classe . '">' . Text::_('TPL_CENTRO_SAIR') . '</button>'
    . HTMLHelper::_('form.token') . '</form>';
?>
<header class="barra">
    <div class="barra__conteudo">
        <a class="barra__marca" href="<?php echo Uri::root(); ?>">
            <?php if ($logo !== '') : ?>
                <img class="barra__logo" src="<?php echo htmlspecialchars($imagem); ?>"
                    alt="<?php echo htmlspecialchars((string) ($displayData['logoAlt'] ?? '')); ?>">
            <?php endif; ?>
            <span class="barra__nome"><?php echo htmlspecialchars($nome); ?></span>
        </a>
        <?php // Lugar do botão "Relatar achado" do plg_system_achados; sem login, fica vazio. ?>
        <span class="barra__achados" data-achados-lugar></span>
        <?php if ($senhaProvisoria) : ?>
            <?php echo $sair('barra__link'); ?>
        <?php elseif ($entrou) : ?>
            <details class="barra__area">
                <summary><?php echo Text::_('TPL_CENTRO_MINHA_AREA'); ?></summary>
                <div class="barra__menu">
                    <div class="barra__pessoa"><?php echo htmlspecialchars((string) $usuario->name); ?></div>
                    <?php foreach ($area as $texto => $endereco) : ?>
                        <a href="<?php echo $endereco; ?>"><?php echo Text::_($texto); ?></a>
                    <?php endforeach; ?>
                    <?php echo $sair('barra__sair'); ?>
                </div>
            </details>
        <?php else : ?>
            <a class="barra__link" href="<?php echo Route::_('index.php?option=com_users&view=login'); ?>">
                <?php echo Text::_('TPL_CENTRO_ENTRAR_BOTAO'); ?></a>
        <?php endif; ?>
    </div>
</header>
