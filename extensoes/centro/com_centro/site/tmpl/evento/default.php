<?php

/**
 * "Pedir evento" (tela 5 do mockup dos formulários, RN-25, RN-27): quem pede, quando, o evento com os documentos
 * (RN-49), apoio do prédio e ciência. Os blocos comuns e os scripts são os da visita, em tmpl/pedido.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Visitas\RegraDosDocumentos;
use Firjan\Component\Centro\Site\Helper\CartaoDeArquivo;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Firjan\Component\Centro\Site\Helper\ModeloDoCampo;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Evento\HtmlView $this */

$blocos = dirname(__DIR__) . '/pedido/';
include $blocos . 'default_script.php';
$tela = $this->tela;
$iniciativas = [
    ['valor' => 'interna', 'texto' => Text::_('COM_CENTRO_PEDIDO_INTERNA')],
    ['valor' => 'cliente', 'texto' => Text::_('COM_CENTRO_PEDIDO_CLIENTE')],
];
$aceitos = implode(',', array_keys(RegraDosDocumentos::TIPOS));
$desenho = $this->desenho;
$textos = $desenho->textos();
// Os blocos da visita, incluídos pelo caminho: loadTemplate procuraria em tmpl/evento.
$incluir = function (string $arquivo) use ($blocos): string {
    ob_start();
    include $blocos . $arquivo;

    return (string) ob_get_clean();
};
$oEvento = function () use ($tela, $desenho, $iniciativas, $aceitos): string {
    $documentos = function () use ($tela, $desenho, $aceitos): string {
        ob_start(); ?>
            <label for="jform_documentos"><?php echo $desenho->rotulo('documentos', 'COM_CENTRO_EVENTO_DOCUMENTOS')
                . ($desenho->obrigatorio('documentos', false) ? ' *' : ''); ?></label>
            <?php echo ModeloDoCampo::faixa('evento', 'o_evento.documentos'); ?>
            <input class="form-control" type="file" id="jform_documentos" name="jform[documentos][]" multiple
                accept="<?php echo $this->escape($aceitos); ?>" aria-describedby="documentos-dica"<?php
                echo $desenho->obrigatorio('documentos', false) ? ' required' : ''; ?>>
            <div class="form-text" id="documentos-dica">
                <?php echo $desenho->ajuda('documentos', 'COM_CENTRO_EVENTO_DOCUMENTOS_DICA'); ?></div>
            <?php echo $tela->erro('documentos'); ?>
        <?php
        $limites = $desenho->limites('documentos');

        return CartaoDeArquivo::envolver(
            (string) ob_get_clean(),
            $limites?->arquivos ?? RegraDosDocumentos::MAXIMO_DE_ARQUIVOS,
            $limites?->megabytes ?? intdiv(RegraDosDocumentos::MAXIMO_DE_BYTES, RegraDosDocumentos::MEGABYTE)
        );
    };

    return $desenho->cabecalhoDoBloco('o_evento', Text::_('COM_CENTRO_EVENTO_O_EVENTO'))
        . $desenho->campos('o_evento', [
        'evento_nome' => fn (): string => $tela->campo('evento_nome'),
        'evento_descricao' => fn (): string => $tela->campo('evento_descricao'),
        'evento_cronograma' => fn (): string => $tela->campo('evento_cronograma'),
        'publicos' => fn (): string => $tela->varias('publicos', 'COM_CENTRO_EVENTO_PUBLICO', $this->publicos),
        'necessidades' => fn (): string
            => $tela->varias('necessidades', 'COM_CENTRO_EVENTO_NECESSIDADES', $this->necessidades),
        'documentos' => $documentos,
        'de_projeto' => fn (): string => $tela->simNao('de_projeto', 'COM_CENTRO_PEDIDO_DE_PROJETO', false),
        'projeto' => fn (): string => '<div class="centro-pedido__revela" data-revela="de_projeto">'
            . $tela->campo('projeto') . '</div>',
        'iniciativa' => fn (): string => Escolha::campo(
            'iniciativa',
            $desenho->texto('iniciativa', 'COM_CENTRO_PEDIDO_INICIATIVA'),
            $iniciativas,
            $tela->valor('iniciativa'),
            $desenho->vazio('iniciativa', ''),
            $tela->erro('iniciativa')
        ),
    ]);
};
?>
<div class="centro-pedido">
    <h1><?php echo $textos->linha('titulo', Text::_('COM_CENTRO_EVENTO_TITULO')); ?></h1>
    <?php echo $textos->introducao(); ?>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=evento.enviar'); ?>" method="post"
        enctype="multipart/form-data" id="centro-pedido" class="form-validate" novalidate data-indice data-resumo
        data-gerente="<?php echo $this->ehGerente ? '1' : '0'; ?>"
        data-ocupacao="<?php echo Uri::base(); ?>index.php?option=com_centro&amp;task=pedido.ocupacao">
        <?php echo $this->desenho->blocos([
            'solicitante' => fn (): string => $incluir('default_quem.php'),
            'quando' => fn (): string => $incluir('default_periodo.php'),
            'o_evento' => fn (): string => $oEvento(),
            'visitantes' => fn (): string => $incluir('default_visitantes.php'),
            'espaco' => fn (): string => $incluir('default_espaco.php'),
            'apoio' => fn (): string => $incluir('default_apoio.php'),
            'ciencia' => fn (): string => $incluir('default_ciencia.php'),
        ]); ?>

        <div class="d-flex gap-2 mt-3">
            <button type="submit" class="btn btn-primary flex-fill validate">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR'); ?></button>
            <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
                <?php echo Text::_('COM_CENTRO_PEDIDO_CANCELAR'); ?></a>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php // RN-100: quem pediu sem login corrige os visitantes com o número e o código. ?>
    <p class="small mt-3"><a href="<?php echo Route::_('index.php?option=com_centro&view=visitantes'); ?>">
        <?php echo Text::_('COM_CENTRO_PEDIDO_CORRIGIR_LINK'); ?></a></p>
    <?php if ($this->emailSetor !== '') : ?>
        <p class="small mt-3">
            <?php echo $this->escape(Text::sprintf('COM_CENTRO_PEDIDO_PREFERE_EMAIL', $this->emailSetor)); ?></p>
    <?php endif; ?>
</div>
