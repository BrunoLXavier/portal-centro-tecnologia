<?php

/**
 * Página inicial: palco (7.2) e área de leitura com os blocos na ordem da especificação (7.3).
 * Demais telas: classe pagina-interna, com a barra superior escura (7.8). Quem entrou vê a barra também na inicial,
 * acima do palco, e o logo das opções do tema vai na barra e no rodapé (achados 9 e 10).
 */

declare(strict_types=1);

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

$entrada = Factory::getApplication()->getInput();
$identidade = Factory::getApplication()->getIdentity();
$entrou = $identidade !== null && !$identidade->guest;
$marca = ['logo' => (string) $this->params->get('logo', ''), 'logoAlt' => (string) $this->params->get('logo_alt', '')];
$logoDoRodape = $marca['logo'] === '' ? '' : HTMLHelper::_('cleanImageURL', $marca['logo'])->url;
$inicial = $entrada->getCmd('option') === 'com_centro' && $entrada->getCmd('view') === 'agenda';
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$ativos = $this->getWebAssetManager()->useStyle('template.centro')->useScript('template.centro.ourela');
if ($inicial) {
    $ativos->useStyle('template.centro.palco')->useScript('template.centro.palco');
}
?>
<!DOCTYPE html>
<html lang="<?php echo $this->language; ?>">
<head>
    <jdoc:include type="metas" />
    <jdoc:include type="styles" />
    <jdoc:include type="scripts" />
</head>
<body class="<?php echo $inicial ? 'pagina-inicial' : 'pagina-interna'; ?>">
    <a class="pular" href="#conteudo"><?php echo Text::_('TPL_CENTRO_PULAR'); ?></a>
    <?php if (!$inicial || $entrou) : ?>
        <?php echo LayoutHelper::render('centro.barra', $marca); ?>
    <?php endif; ?>
    <?php if ($inicial) : ?>
        <div class="palco" data-palco>
            <div class="palco__tela"><canvas aria-hidden="true"></canvas></div>
            <div class="palco__texto">
                <div class="palco__placa">
                    <p class="palco__titulo"><?php echo Text::_('TPL_CENTRO_SITE'); ?></p>
                    <div class="palco__linha"><?php echo Text::_('TPL_CENTRO_PALCO_LINHA'); ?></div>
                    <div class="palco__convite" aria-hidden="true">
                        <?php echo Text::_('TPL_CENTRO_PALCO_CONVITE'); ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <main class="leitura" id="conteudo" tabindex="-1">
        <div class="leitura__coluna" data-ourela>
            <jdoc:include type="message" />
            <jdoc:include type="component" />
            <?php if ($inicial) : ?>
                <?php foreach (['noticias', 'numeros', 'predio', 'projetos', 'participe'] as $posicao) : ?>
                    <?php if ($this->countModules($posicao)) : ?>
                        <jdoc:include type="modules" name="<?php echo $posicao; ?>" style="none" />
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    <?php if ($inicial && $this->countModules('rodape')) : ?>
        <footer class="rodape">
            <div class="rodape__conteudo">
                <?php if ($logoDoRodape !== '') : ?>
                    <img class="rodape__logo" src="<?php echo htmlspecialchars($logoDoRodape); ?>"
                        alt="<?php echo htmlspecialchars($marca['logoAlt']); ?>">
                <?php endif; ?>
                <jdoc:include type="modules" name="rodape" style="none" />
            </div>
        </footer>
    <?php endif; ?>
</body>
</html>
