<?php

/**
 * Um bloco da tela 2 (RN-116, RN-117): o bloco comum vira uma linha com o endereço da sua configuração; nos outros,
 * cada campo de cima abre um tbody com os dependentes que o seguem, e o tbody inteiro se move.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Formularios\PosicaoDoBloco;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

$bloco = $this->bloco;
$livre = $bloco->posicao === PosicaoDoBloco::Livre;
$padraoDoTitulo = Text::_($bloco->titulo);
$tituloMudado = (string) $this->configuracao->tituloDoBloco($bloco->chave);
$introducao = (string) $this->configuracao->introducaoDoBloco($bloco->chave);
$titulo = $this->escape($tituloMudado === '' ? $padraoDoTitulo : $tituloMudado);
$grupos = [];
foreach ($this->campos as $campo) {
    if ($grupos === [] || $this->deCima($campo)) {
        $grupos[] = [];
    }
    $grupos[array_key_last($grupos)][] = $campo;
}
$vagas = $this->vagas(array_map(fn (array $grupo) => $this->indiceDoCampo($grupo[0]), $grupos));
?>
<section class="card mb-4" <?php echo $livre ? 'data-item draggable="true"' : ''; ?>
    aria-labelledby="bloco-<?php echo $bloco->chave; ?>"
    data-padrao-titulo="<?php echo $this->escape($padraoDoTitulo); ?>">
    <div class="card-header d-flex align-items-center gap-2 <?php
        echo $tituloMudado . $introducao === '' ? '' : 'table-warning'; ?>">
        <?php if ($livre) : ?>
            <?php echo $this->loadTemplate('alca'); ?>
            <input type="hidden" name="blocos[<?php echo $bloco->chave; ?>][ordem]" data-ordem
                value="<?php echo $this->ordemDoBloco; ?>">
        <?php endif; ?>
        <h2 class="h5 mb-0" id="bloco-<?php echo $bloco->chave; ?>" data-nome><?php echo $titulo; ?></h2>
        <?php if (!$livre) : ?>
            <span class="small text-body-secondary">
                <?php echo Text::_('COM_CENTRO_FORMULARIOS_SEMPRE_' . strtoupper($bloco->posicao->value)); ?></span>
        <?php endif; ?>
        <?php if (isset($this->erros[$bloco->chave])) : ?>
            <span class="text-danger small"><?php echo $this->escape($this->erros[$bloco->chave]); ?></span>
        <?php endif; ?>
        <?php if ($bloco->comum === null) : ?>
            <input type="hidden" name="blocos[<?php echo $bloco->chave; ?>][rotulo]" data-bloco-rotulo
                value="<?php echo $this->escape($tituloMudado); ?>">
            <input type="hidden" name="blocos[<?php echo $bloco->chave; ?>][ajuda]" data-bloco-ajuda
                value="<?php echo $this->escape($introducao); ?>">
            <button type="button" class="btn btn-outline-secondary btn-sm ms-auto" data-editar-bloco>
                <?php echo Text::_('COM_CENTRO_FORMULARIOS_EDITAR_BLOCO'); ?>
                <span class="visually-hidden"><?php echo $titulo; ?></span>
            </button>
        <?php endif; ?>
    </div>
    <?php if ($bloco->comum !== null) : ?>
        <div class="card-body">
            <?php echo Text::_('COM_CENTRO_FORMULARIOS_BLOCO_COMUM'); ?>
            <?php $comum = 'index.php?option=com_centro&view=formulario&formulario=' . $bloco->comum; ?>
            <a href="<?php echo Route::_($comum); ?>">
                <?php echo Text::_('COM_CENTRO_FORMULARIOS_CONFIGURAR_COMUM'); ?></a>
        </div>
    <?php else : ?>
        <table class="table align-middle mb-0">
            <caption class="visually-hidden"><?php echo $titulo; ?></caption>
            <thead>
                <tr>
                    <td class="w-1"></td>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_FORMULARIOS_CAMPO'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_FORMULARIOS_APARECE'); ?></th>
                    <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_FORMULARIOS_OBRIGATORIO'); ?></th>
                    <th scope="col" class="w-20"><?php echo Text::_('COM_CENTRO_FORMULARIOS_LIMITE'); ?></th>
                    <td class="w-1"></td>
                </tr>
            </thead>
            <?php foreach ($grupos as $grupo) : ?>
                <tbody data-item draggable="true">
                    <?php $this->ordemDoCampo = (int) array_shift($vagas); ?>
                    <?php foreach ($grupo as $campo) : ?>
                        <?php $this->campo = $campo; ?>
                        <?php echo $this->loadTemplate('campo'); ?>
                    <?php endforeach; ?>
                </tbody>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</section>
