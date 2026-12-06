<?php

/**
 * A coluna da configuração (RN-169): a busca, Textos da página, E-mails de aviso e os blocos na ordem do formulário,
 * cada um com o número de campos (o script acrescenta o de mudanças). Os blocos do meio se arrastam aqui (RN-116):
 * a ordem de cada um vai no campo oculto do item.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Formularios\PosicaoDoBloco;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

[$daPagina, $porEmail] = $this->textosSeparados();
$item = fn (string $painel, string $nome, string $contagem): string => '<button type="button" '
    . 'class="centro-blocos__botao" data-mostrar="' . $painel . '"><span data-nome-do-painel>' . $this->escape($nome)
    . '</span><small><span data-contagem>' . $this->escape($contagem) . '</span> <span class="centro-marcador '
    . 'centro-marcador--mudou" data-mudancas hidden></span></small></button>';
$textos = array_filter([
    $daPagina === [] ? '' : $item(
        'painel-textos',
        Text::_('COM_CENTRO_FORMULARIOS_SECAO_TEXTOS'),
        (string) count($daPagina)
    ),
    $porEmail === [] ? '' : $item(
        'painel-emails',
        Text::_('COM_CENTRO_FORMULARIOS_EMAILS'),
        Text::plural('COM_CENTRO_FORMULARIOS_N_EMAILS', count($porEmail))
    ),
]);
$porPosicao = ['primeiro' => [], 'livre' => [], 'ultimo' => []];
foreach ($this->blocosNaTela() as $grupo) {
    $porPosicao[$grupo[0]->posicao->value][] = $grupo;
}
$doBloco = function (array $grupo) use ($item): string {
    [$bloco, $campos, $ordem] = $grupo;
    $mudado = (string) $this->configuracao->tituloDoBloco($bloco->chave);
    $nome = $mudado === '' ? Text::_($bloco->titulo) : $mudado;
    $contagem = $bloco->comum === null ? (string) count($campos) : Text::_('COM_CENTRO_FORMULARIOS_COMUM');
    $botao = $item('painel-bloco-' . $bloco->chave, $nome, $contagem);
    if ($bloco->posicao !== PosicaoDoBloco::Livre) {
        return '<li class="centro-blocos__item"><span class="centro-blocos__alca"></span>' . $botao . '</li>';
    }

    return '<li class="centro-blocos__item" data-item draggable="true"><span class="centro-blocos__alca">'
        . $this->loadTemplate('alca') . '<input type="hidden" name="blocos[' . $bloco->chave . '][ordem]" data-ordem'
        . ' value="' . $ordem . '"></span>' . $botao . '</li>';
};
?>
<nav class="card centro-indice__coluna centro-blocos" aria-label="<?php
    echo Text::_('COM_CENTRO_FORMULARIOS_COLUNA'); ?>">
    <label class="visually-hidden" for="centro-procurar-campo">
        <?php echo Text::_('COM_CENTRO_FORMULARIOS_PROCURAR'); ?></label>
    <input type="search" class="form-control" id="centro-procurar-campo" data-busca
        placeholder="<?php echo Text::_('COM_CENTRO_FORMULARIOS_PROCURAR'); ?>">
    <p class="centro-indice__titulo" data-busca-achados hidden></p>
    <?php if ($textos !== []) : ?>
        <h2 class="centro-indice__titulo" data-sem-busca><?php echo Text::_('COM_CENTRO_FORMULARIOS_TEXTOS'); ?></h2>
        <ul class="centro-blocos__lista">
            <?php foreach ($textos as $linha) : ?>
                <li class="centro-blocos__item"><span class="centro-blocos__alca"></span><?php echo $linha; ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <h2 class="centro-indice__titulo" data-sem-busca><?php echo Text::_('COM_CENTRO_FORMULARIOS_BLOCOS'); ?></h2>
    <ul class="centro-blocos__lista"><?php echo implode('', array_map($doBloco, $porPosicao['primeiro'])); ?></ul>
    <ul class="centro-blocos__lista" data-lista>
        <?php echo implode('', array_map($doBloco, $porPosicao['livre'])); ?></ul>
    <ul class="centro-blocos__lista"><?php echo implode('', array_map($doBloco, $porPosicao['ultimo'])); ?></ul>
    <p class="form-text px-3" data-busca-limpar hidden>
        <?php echo Text::_('COM_CENTRO_FORMULARIOS_BUSCA_SOMEM'); ?>
        <button type="button" class="btn btn-link p-0 align-baseline" data-limpar>
            <?php echo Text::_('COM_CENTRO_FORMULARIOS_LIMPAR'); ?></button>
    </p>
</nav>
