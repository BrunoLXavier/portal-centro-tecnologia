<?php

/**
 * Tela 4: pedir visita (RF-12, RN-26), na ordem do mockup dos formulários: quem pede, quando, a visita, apoio do
 * prédio e ciência. Seleção para tudo, exceto nome, e-mail, telefone e os textos que a lista não prevê (RN-01).
 * Os blocos comuns ficam em default_quem, default_periodo, default_apoio e default_ciencia; os scripts, em
 * default_script.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

echo $this->loadTemplate('script');
$tela = $this->tela;
/**
 * Lista em linhas ou em seleção, conforme o tamanho (RN-06): Tipo, Objetivo e Área de interesse (chamados 20 e 64).
 * Com $outra, termina com "Não está na lista" (RN-04).
 *
 * @param list<Opcao> $opcoes
 */
$escolha = function (string $nome, string $rotulo, array $opcoes, bool $outra = false) use ($tela): string {
    $linhas = array_map(static fn (Opcao $opcao): array
        => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento], $opcoes);
    if ($outra) {
        $linhas[] = [
            'valor' => (string) PedidoDeVisita::NAO_ESTA_NA_LISTA,
            'texto' => Text::_('COM_CENTRO_NAO_ESTA_NA_LISTA'),
        ];
    }

    return Escolha::campo($nome, Text::_($rotulo), $linhas, $tela->valor($nome), '', $tela->erro($nome));
};
// Origem e iniciativa: escolhas fixas, por serem binárias (RN-29).
$fixa = static function (string $nome, string $rotulo, array $valores) use ($tela): string {
    $linhas = [];
    foreach ($valores as $valor => $texto) {
        $linhas[] = ['valor' => (string) $valor, 'texto' => Text::_($texto)];
    }

    return Escolha::campo($nome, Text::_($rotulo), $linhas, $tela->valor($nome), '', $tela->erro($nome));
};
?>
<div class="centro-pedido">
    <h1><?php echo Text::_('COM_CENTRO_PEDIDO_TITULO'); ?></h1>
    <p class="centro-pedido__prazo"><?php echo Text::sprintf('COM_CENTRO_PEDIDO_PRAZO_VISITA', $this->prazoDias); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=pedido.enviar'); ?>" method="post"
        id="centro-pedido" class="form-validate" novalidate data-gerente="<?php echo $this->ehGerente ? '1' : '0'; ?>"
        data-ocupacao="<?php echo Uri::base(); ?>index.php?option=com_centro&amp;task=pedido.ocupacao">
        <?php echo $this->loadTemplate('quem') . $this->loadTemplate('periodo'); ?>

        <h2><?php echo Text::_('COM_CENTRO_PEDIDO_A_VISITA'); ?></h2>
        <?php echo $escolha('tipo_id', 'COM_CENTRO_PEDIDO_TIPO', $this->tipos); ?>
        <?php $escolhidas = array_map('intval', (array) $this->form->getValue('organizacoes', null, [])); ?>
        <div class="control-group organizacoes" data-organizacoes
            data-tirar="<?php echo Text::_('COM_CENTRO_PEDIDO_TIRAR'); ?>">
            <label for="jform_organizacoes"><?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES'); ?> *</label>
            <div class="organizacoes__incluir">
                <select class="form-select" id="jform_organizacoes" name="jform[organizacoes][]">
                    <option value=""><?php echo Text::_('COM_CENTRO_PEDIDO_ESCOLHA_NA_LISTA'); ?></option>
                    <?php foreach ($this->organizacoes as $organizacao) : ?>
                        <option value="<?php echo (int) $organizacao->id; ?>">
                            <?php echo $this->escape($organizacao->nome); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="btn btn-outline-primary" data-incluir hidden>
                    <?php echo Text::_('COM_CENTRO_PEDIDO_INCLUIR'); ?></button>
            </div>
            <ul class="organizacoes__escolhidas" data-escolhidas>
                <?php foreach ($this->organizacoes as $organizacao) : ?>
                    <?php if (in_array((int) $organizacao->id, $escolhidas, true)) : ?>
                        <li><?php echo $this->escape($organizacao->nome); ?>
                            <input type="hidden" name="jform[organizacoes][]"
                                value="<?php echo (int) $organizacao->id; ?>">
                            <button type="button" data-tirar
                                aria-label="<?php echo Text::_('COM_CENTRO_PEDIDO_TIRAR'); ?>">×</button>
                        </li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
            <?php echo $tela->erro('organizacoes'); ?>
        </div>
        <div class="control-group">
            <label for="jform_organizacoes_texto">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_TEXTO'); ?></label>
            <textarea class="form-control" id="jform_organizacoes_texto" name="jform[organizacoes_texto]" rows="2"
                aria-describedby="organizacoes-dica"><?php
                echo $this->escape($tela->valor('organizacoes_texto')); ?></textarea>
            <div class="form-text" id="organizacoes-dica">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_DICA'); ?></div>
            <?php echo $tela->erro('organizacoes_texto'); ?>
        </div>
        <?php echo $fixa('procedencia', 'COM_CENTRO_PEDIDO_PROCEDENCIA', [
            'nacional' => 'COM_CENTRO_PEDIDO_NACIONAL',
            'internacional' => 'COM_CENTRO_PEDIDO_INTERNACIONAL',
        ]) . $escolha('area_interesse_id', 'COM_CENTRO_PEDIDO_AREA_INTERESSE', $this->areas); ?>
        <?php echo $escolha('objetivo_id', 'COM_CENTRO_PEDIDO_OBJETIVO', $this->objetivos, true)
            . $tela->campo('objetivo_texto'); ?>
        <?php echo $tela->varias(
            'laboratorios',
            'COM_CENTRO_PEDIDO_LABORATORIOS',
            $this->laboratorios,
            'COM_CENTRO_PEDIDO_LABORATORIOS_DICA'
        ); ?>
        <?php echo $tela->simNao('de_projeto', 'COM_CENTRO_PEDIDO_DE_PROJETO', false); ?>
        <div class="centro-pedido__revela" data-revela="de_projeto"><?php echo $tela->campo('projeto'); ?></div>
        <?php echo $fixa('iniciativa', 'COM_CENTRO_PEDIDO_INICIATIVA', [
            'interna' => 'COM_CENTRO_PEDIDO_INTERNA',
            'cliente' => 'COM_CENTRO_PEDIDO_CLIENTE',
        ]); ?>

        <?php include __DIR__ . '/default_visitantes.php'; ?>
        <?php echo $this->loadTemplate('apoio') . $this->loadTemplate('ciencia'); ?>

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
