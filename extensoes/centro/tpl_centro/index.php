<?php

/**
 * Página inicial: palco (7.2) e área de leitura com os blocos Agenda, Notícias, Unidade, Contatos e Pedidos, nessa
 * ordem (7.3, RN-142); cada bloco tem um id para o menu.
 * Demais telas: classe pagina-interna. A barra superior escura (7.8) vale em todas as telas, também na inicial,
 * acima do palco, com "Entrar" para quem não entrou (chamado 16); o logo das opções do tema vai na barra e no rodapé.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Novidades;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

\defined('_JEXEC') or die;

/** @var \Joomla\CMS\Document\HtmlDocument $this */

$entrada = Factory::getApplication()->getInput();
$texto = fn (string $nome, string $padrao): string => trim((string) $this->params->get($nome, '')) ?: Text::_($padrao);
$marca = [
    'logo' => (string) $this->params->get('logo', ''),
    'logoAlt' => (string) $this->params->get('logo_alt', ''),
    'nome' => $texto('nome_do_site', 'TPL_CENTRO_SITE'),
];
$imagemDoLogo = $marca['logo'] === '' ? '' : HTMLHelper::_('cleanImageURL', $marca['logo'])->url;
$inicial = $entrada->getCmd('option') === 'com_centro' && $entrada->getCmd('view') === 'agenda';
$this->setMetaData('viewport', 'width=device-width, initial-scale=1');
$favicon = (string) $this->params->get('favicon', '');
if ($favicon !== '') {
    $this->addHeadLink(HTMLHelper::_('cleanImageURL', $favicon)->url, 'icon', 'rel');
}
$ativos = $this->getWebAssetManager()->useStyle('template.centro')->useScript('template.centro.ourela');
if ($inicial) {
    $ativos->useStyle('template.centro.palco')->useScript('template.centro.palco')
        ->useScript('template.centro.numeros');
}
// Rodapé com o LinkedIn da unidade (RN-46, achado 75); opção vazia tira o ícone.
$linkedinPadrao = 'https://www.linkedin.com/company/firjansenaisesitecnologia/posts/';
$linkedin = trim((string) $this->params->get('linkedin', $linkedinPadrao));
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
    <?php echo LayoutHelper::render('centro.barra', $marca); ?>
    <?php if ($inicial) : ?>
        <div class="palco" data-palco>
            <?php // O texto fica dentro da tela fixa: só a trama anima ao rolar (achado do palco, 04/12). ?>
            <div class="palco__tela"><canvas aria-hidden="true"></canvas>
            <div class="palco__texto">
                <div class="palco__placa">
                    <?php // Logo das opções do tema na placa, onde o contraste é garantido (chamado 27). ?>
                    <?php if ($imagemDoLogo !== '') : ?>
                        <img class="palco__logo" src="<?php echo htmlspecialchars($imagemDoLogo); ?>"
                            alt="<?php echo htmlspecialchars($marca['logoAlt']); ?>">
                    <?php endif; ?>
                    <?php // Textos editáveis nas opções do tema (chamado 63). ?>
                    <p class="palco__titulo">
                        <?php echo htmlspecialchars($texto('palco_titulo', 'TPL_CENTRO_SITE')); ?></p>
                    <div class="palco__linha">
                        <?php echo htmlspecialchars($texto('palco_linha', 'TPL_CENTRO_PALCO_LINHA')); ?></div>
                    <div class="palco__convite" aria-hidden="true">
                        <?php echo htmlspecialchars($texto('palco_convite', 'TPL_CENTRO_PALCO_CONVITE')); ?></div>
                </div>
            </div>
            </div>
        </div>
    <?php endif; ?>
    <main class="leitura" id="conteudo" tabindex="-1">
        <div class="leitura__coluna" data-ourela>
            <jdoc:include type="message" />
            <jdoc:include type="component" />
            <?php if ($inicial) : ?>
                <?php // Notícias: destaques com foto e as demais em texto, sob um título só (chamado 31). ?>
                <?php if ($this->countModules('noticias')) : ?>
                    <section class="bloco-noticias" id="noticias">
                        <h2<?php echo Novidades::nasNoticias() ? ' data-novidade' : ''; ?>>
                            <?php echo Text::_('TPL_CENTRO_NOTICIAS_TITULO'); ?></h2>
                        <p class="bloco-frase"><?php echo Text::_('TPL_CENTRO_NOTICIAS_FRASE'); ?></p>
                        <jdoc:include type="modules" name="noticias" style="none" />
                    </section>
                <?php endif; ?>
                <?php foreach (['numeros', 'predio', 'participe'] as $posicao) : ?>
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
                <?php if ($imagemDoLogo !== '') : ?>
                    <img class="rodape__logo" src="<?php echo htmlspecialchars($imagemDoLogo); ?>"
                        alt="<?php echo htmlspecialchars($marca['logoAlt']); ?>">
                <?php endif; ?>
                <jdoc:include type="modules" name="rodape" style="none" />
                <?php if (preg_match('#^https://#i', $linkedin) === 1) : ?>
                    <a class="rodape__rede" href="<?php echo htmlspecialchars($linkedin); ?>" target="_blank"
                        rel="noopener" aria-label="<?php echo Text::_('TPL_CENTRO_LINKEDIN'); ?>"
                        title="<?php echo Text::_('TPL_CENTRO_LINKEDIN'); ?>">
                        <svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false">
                            <path fill="currentColor" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5z
                                M3 9.5h4V21H3zM9.5 9.5h3.8v1.6h.06c.53-1 1.83-2.06 3.77-2.06 4.03 0 4.77 2.65 4.77
                                6.1V21h-4v-5.1c0-1.22 -.02-2.78-1.7-2.78-1.7 0-1.96 1.33-1.96
                                2.7V21h-4z"/>
                        </svg></a>
                <?php endif; ?>
            </div>
        </footer>
    <?php endif; ?>
</body>
</html>
