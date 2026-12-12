<?php

/**
 * Barra superior escura (especificação, 7.8; achados 9 e 10, mockup 2026-12-04-barra-e-logos): logo das opções do
 * tema, "Relatar achado" e "Minha área" (Minhas visitas, Minhas pautas, Meus achados, Minha conta, Sair) para quem
 * entrou; só "Entrar" para quem não entrou, porque o logo já leva ao início (chamado 37). Com senha provisória,
 * só "Sair" (tela 19). Menu do site (RN-45, achado 72; RN-126): um item por bloco da página inicial, na ordem dos
 * módulos (ADR 0010), que desce até o bloco; no computador, numa linha abaixo da barra; no celular, no botão "Menu".
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\BlocosDaInicial;
use Firjan\Component\Centro\Site\Helper\Lembretes;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var array{logo?: string, logoAlt?: string, nome?: string, semAtual?: bool} $displayData */

$usuario = Factory::getApplication()->getIdentity();
$entrou = $usuario !== null && !$usuario->guest;
$senhaProvisoria = $entrou && (bool) $usuario->requireReset;
$logo = (string) ($displayData['logo'] ?? '');
$nome = (string) ($displayData['nome'] ?? Text::_('TPL_CENTRO_SITE'));
$imagem = $logo === '' ? '' : HTMLHelper::_('cleanImageURL', $logo)->url;
$envios = Route::_('index.php?option=com_centro&view=meusenvios');
// RN-54: "Como foi …?" dos pedidos realizados de quem entrou; leva ao Enviar notícia já ligado ao pedido.
$lembretes = $entrou && !$senhaProvisoria && ComponentHelper::isEnabled('com_centro') ? Lembretes::daContaAtual() : [];
if ($lembretes !== []) {
    Factory::getApplication()->getLanguage()->load('com_centro', JPATH_SITE . '/components/com_centro');
}
// RN-96 (achado 92): um item por formulário, na ordem do mockup.
$area = array_filter([
    'TPL_CENTRO_MINHAS_VISITAS' => $envios,
    'TPL_CENTRO_MEUS_EVENTOS' => Route::_('index.php?option=com_centro&view=meusenvios&layout=eventos'),
    'TPL_CENTRO_MINHAS_PAUTAS' => Route::_('index.php?option=com_centro&view=meusenvios&layout=noticias'),
    'TPL_CENTRO_MINHAS_MANUTENCOES' => Route::_('index.php?option=com_centro&view=meusenvios&layout=manutencoes'),
    'TPL_CENTRO_MEUS_ACESSOS' => Route::_('index.php?option=com_centro&view=meusenvios&layout=acessos'),
    // RN-96 (fase 5): os pedidos administrativos, depois dos acessos.
    'TPL_CENTRO_MEUS_ADMINISTRATIVOS' => Route::_('index.php?option=com_centro&view=meusadministrativos'),
    'TPL_CENTRO_MEUS_ACHADOS' => ComponentHelper::isEnabled('com_achados')
        ? Route::_('index.php?option=com_achados&view=meusachados') : '',
    'TPL_CENTRO_MINHA_CONTA' => Route::_('index.php?option=com_users&view=profile'),
]);
// Os itens do menu principal (RN-126, ADR 0010): um por bloco da página inicial, na ordem dos módulos da posição
// "inicio"; o bloco despublicado sai do menu. Cada item desce até o seu bloco (RN-142).
$menuDoSite = Factory::getApplication()->getMenu();
$inicio = $menuDoSite->getItems(['menutype', 'alias'], ['mainmenu', 'inicio'], true);
$menu = [];
if (is_object($inicio) && ComponentHelper::isEnabled('com_centro')) {
    // Na página inicial, o servidor não vê a âncora: o primeiro bloco fica marcado.
    // Na página de erro, o item ativo é o Início, mas nenhum bloco está na tela.
    $naInicial = empty($displayData['semAtual']) && (int) $inicio->id === (int) $menuDoSite->getActive()?->id;
    foreach (BlocosDaInicial::doMenu() as $posicao => $bloco) {
        $menu[] = ['texto' => $bloco['titulo'],
            'link' => Route::_('index.php?Itemid=' . (int) $inicio->id) . '#' . $bloco['ancora'],
            'atual' => $naInicial && $posicao === 0];
    }
}
$links = static fn (string $classe): string => implode('', array_map(
    static fn (array $item): string => '<a class="' . $classe . '" href="' . htmlspecialchars($item['link']) . '"'
        . ($item['atual'] ? ' aria-current="page"' : '') . '>' . htmlspecialchars($item['texto']) . '</a>',
    $menu
));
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
        <?php if ($menu !== []) : ?>
            <details class="barra__area barra__menu-celular">
                <summary><?php echo Text::_('TPL_CENTRO_MENU'); ?></summary>
                <nav class="barra__menu" aria-label="<?php echo Text::_('TPL_CENTRO_MENU'); ?>">
                    <?php echo $links('barra__item'); ?></nav>
            </details>
        <?php endif; ?>
        <?php // Lugar do botão "Relatar achado" do plg_system_achados; sem login, fica vazio. ?>
        <span class="barra__achados" data-achados-lugar></span>
        <?php if ($senhaProvisoria) : ?>
            <?php echo $sair('barra__link'); ?>
        <?php elseif ($entrou) : ?>
            <details class="barra__area">
                <summary><?php echo Text::_('TPL_CENTRO_MINHA_AREA'); ?><?php echo $lembretes === []
                    ? '' : ' <span class="barra__aviso" aria-hidden="true"></span>'; ?></summary>
                <div class="barra__menu">
                    <div class="barra__pessoa" data-captura="ocultar">
                        <?php echo htmlspecialchars((string) $usuario->name); ?></div>
                    <?php foreach ($lembretes as $lembrete) : ?>
                        <a class="barra__lembrete" href="<?php echo Lembretes::contar($lembrete); ?>">
                            <?php echo htmlspecialchars(Lembretes::pergunta($lembrete)); ?></a>
                    <?php endforeach; ?>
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
    <?php if ($menu !== []) : ?>
        <nav class="barra__navegacao" aria-label="<?php echo Text::_('TPL_CENTRO_MENU'); ?>">
            <div class="barra__links"><?php echo $links('barra__nav-item'); ?></div>
        </nav>
    <?php endif; ?>
</header>
