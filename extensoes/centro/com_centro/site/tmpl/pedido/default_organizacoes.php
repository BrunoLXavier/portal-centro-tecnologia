<?php

/**
 * Bloco "Organizações" do Pedir visita (RN-05, RN-181, RN-183): as organizações visitantes, com "Outra" e o
 * "Quais organizações?" que ela abre, e se a visita é nacional ou internacional.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$desenho = $this->desenho;
// Organizações (RN-05, chamado 101): seleção múltipla com busca por digitação, pelo fancy-select do Joomla
// (Choices.js); cada escolhida vira uma etiqueta com ×. Sem JavaScript, fica a seleção múltipla comum. RN-181: "Outra"
// no fim abre "Quais organizações?" (organizacoes_texto), que o formulario-site.js liga só com ela escolhida.
$organizacoes = function () use ($tela, $desenho): string {
    $escolhidas = array_map('strval', (array) $this->form->getValue('organizacoes', null, []));
    Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
    Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');
    $this->getDocument()->getWebAssetManager()->usePreset('choicesjs')->useScript('webcomponent.field-fancy-select');
    $opcoes = array_map(static fn ($organizacao): array => [
        'valor' => (string) (int) $organizacao->id,
        'texto' => (string) $organizacao->nome,
        'definicao' => '',
    ], $this->organizacoes);
    $opcoes[] = [
        'valor' => RespostaOutro::VALOR,
        'texto' => Text::_('COM_CENTRO_SITE_UNIDADE_OUTRA'),
        'definicao' => Text::_('COM_CENTRO_SITE_OUTRO_DEFINICAO'),
    ];
    ob_start(); ?>
        <div class="control-group organizacoes">
            <label for="jform_organizacoes"><?php
                echo $desenho->rotulo('organizacoes', 'COM_CENTRO_PEDIDO_ORGANIZACOES'); ?> *</label>
            <joomla-field-fancy-select
                placeholder="<?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_BUSCA'); ?>">
                <select class="form-select" id="jform_organizacoes" name="jform[organizacoes][]" multiple>
                    <?php foreach ($opcoes as $opcao) : ?>
                        <?php $marcada = in_array($opcao['valor'], $escolhidas, true) ? ' selected' : ''; ?>
                        <?php $descricao = $opcao['definicao'] === '' ? ''
                            : ' data-label-description="' . $this->escape($opcao['definicao']) . '"'; ?>
                        <option value="<?php echo $opcao['valor']; ?>"<?php echo $marcada . $descricao; ?>>
                            <?php echo $this->escape($opcao['texto']); ?></option>
                    <?php endforeach; ?>
                </select>
            </joomla-field-fancy-select>
            <?php echo $tela->erro('organizacoes'); ?>
        </div>
    <?php return (string) ob_get_clean();
};
$organizacoesTexto = function () use ($tela, $desenho): string {
    $aberto = in_array(RespostaOutro::VALOR, (array) $this->form->getValue('organizacoes', null, []), true);
    ob_start(); ?>
        <div class="control-group centro-pedido__revela centro-outro" data-outro="jform[organizacoes]"<?php
            echo $aberto ? '' : ' hidden'; ?>>
            <label for="jform_organizacoes_texto">
                <?php echo $desenho->rotulo('organizacoes_texto', 'COM_CENTRO_PEDIDO_ORGANIZACOES_TEXTO'); ?> *</label>
            <div class="form-text" id="organizacoes-dica">
                <?php echo $desenho->ajuda('organizacoes_texto', 'COM_CENTRO_PEDIDO_ORGANIZACOES_DICA'); ?></div>
            <textarea class="form-control" id="jform_organizacoes_texto" name="jform[organizacoes_texto]" rows="2"
                aria-describedby="organizacoes-dica"<?php
                echo $aberto ? ' required' : ' disabled';
                echo rtrim(' ' . $desenho->atributos('organizacoes_texto', '')); ?>><?php
                echo $this->escape($tela->valor('organizacoes_texto')); ?></textarea>
            <?php echo $tela->erro('organizacoes_texto'); ?>
        </div>
    <?php return (string) ob_get_clean();
};
// Nacional ou internacional: escolha fixa, por ser binária (RN-29).
$procedencia = static fn (): string => Escolha::campo(
    'procedencia',
    $desenho->texto('procedencia', 'COM_CENTRO_PEDIDO_PROCEDENCIA'),
    [
        ['valor' => 'nacional', 'texto' => Text::_('COM_CENTRO_PEDIDO_NACIONAL')],
        ['valor' => 'internacional', 'texto' => Text::_('COM_CENTRO_PEDIDO_INTERNACIONAL')],
    ],
    $tela->valor('procedencia'),
    $desenho->vazio('procedencia', ''),
    $tela->erro('procedencia')
);
?>
        <h2><?php echo $desenho->tituloDoBloco('organizacoes', Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_BLOCO')); ?></h2>
        <?php echo $desenho->introducaoDoBloco('organizacoes') . $desenho->campos('organizacoes', [
            'organizacoes' => $organizacoes,
            'organizacoes_texto' => $organizacoesTexto,
            'procedencia' => $procedencia,
        ]); ?>
