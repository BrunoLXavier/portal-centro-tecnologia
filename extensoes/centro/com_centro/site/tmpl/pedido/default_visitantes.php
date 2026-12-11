<?php

/**
 * Bloco "Visitantes" do Pedir visita e do Pedir evento (RN-98, RN-99; telas 1 e 2 do mockup da fase 4): cartões
 * com nome e e-mail obrigatórios e os opcionais, "Adicionar visitante", "Colar lista" e a ciência, exigida só
 * quando há visitantes. Os cartões novos saem do <template>, pelo script do fim.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

// Só os erros, sem o formulário do Joomla: o bloco serve também a "Corrigir visitantes" (RN-100).
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . str_replace('.', '-', $nome) . '">'
        . htmlspecialchars($this->erros[$nome], ENT_QUOTES, 'UTF-8') . '</div>'
    : '';
$texto = static fn (array $cartao, string $campo): string
    => htmlspecialchars(is_scalar($cartao[$campo] ?? null) ? (string) $cartao[$campo] : '', ENT_QUOTES, 'UTF-8');
// A configuração do bloco comum (RN-116); "Corrigir visitantes" desenha o bloco sem ela, como hoje.
$desenho = ($this->desenho ?? null)?->comum('visitantes');
$cartao = function (string $indice, array $valores) use ($erro, $texto, $desenho): string {
    // $depois entra no grupo, depois do campo, como a seleção da organização (RN-182).
    $campo = function (
        string $nome,
        string $rotulo,
        string $extra,
        string $depois = ''
    ) use (
        $indice,
        $valores,
        $erro,
        $texto,
        $desenho
    ) {
        $id = "jform_visitantes_{$indice}_{$nome}";
        $extra = $desenho?->atributos($nome, $extra) ?? $extra;

        return '<div class="control-group"' . ($depois === '' ? '' : ' data-organizacao') . '><label for="' . $id . '">'
            . ($desenho?->rotulo($nome, $rotulo) ?? Text::_($rotulo))
            . (str_contains($extra, 'required') ? ' *' : '') . '</label><input class="form-control" id="' . $id
            . '" name="jform[visitantes][' . $indice . '][' . $nome . ']" value="' . $texto($valores, $nome) . '" '
            . $extra . '>' . $depois . $erro("visitantes.{$indice}.{$nome}") . '</div>';
    };
    $primeira = $texto($valores, 'primeira_vez');
    $simNao = '';
    foreach (['1' => 'COM_CENTRO_PEDIDO_SIM', '0' => 'COM_CENTRO_PEDIDO_NAO'] as $valor => $rotulo) {
        $simNao .= '<label class="escolha__item"><input type="radio" name="jform[visitantes][' . $indice
            . '][primeira_vez]" value="' . $valor . '"' . ($primeira === (string) $valor ? ' checked' : '')
            . '><span class="escolha__texto">' . Text::_($rotulo) . '</span></label>';
    }
    $trechos = [
        'nome' => fn (): string => $campo(
            'nome',
            'COM_CENTRO_VISITANTE_NOME',
            'maxlength="150" required ' . DadoPessoal::ATRIBUTO
        ),
        'email' => fn (): string => $campo(
            'email',
            'COM_CENTRO_VISITANTE_EMAIL',
            'type="email" maxlength="150" required'
        ),
        // RN-182: a organização; o script troca o texto pela seleção das organizações do pedido, quando há.
        'empresa' => fn (): string => $campo(
            'empresa',
            'COM_CENTRO_VISITANTE_EMPRESA',
            'maxlength="150"',
            '<select class="form-select" id="jform_visitantes_' . $indice . '_empresa_escolha"'
                . ' name="jform[visitantes][' . $indice . '][empresa]" disabled hidden></select>'
        ),
        'cargo' => fn (): string => $campo('cargo', 'COM_CENTRO_VISITANTE_CARGO', 'maxlength="150"'),
        'telefone' => fn (): string => $campo(
            'telefone',
            'COM_CENTRO_VISITANTE_TELEFONE',
            'type="tel" maxlength="30" data-formato="telefone"'
        ),
        'cpf' => fn (): string => ($this->cpfDisponivel
            ? $campo('cpf', 'COM_CENTRO_VISITANTE_CPF', 'inputmode="numeric" maxlength="14" '
                . DadoPessoal::ATRIBUTO) : '')
            . ($texto($valores, 'cpf_gravado') === '' ? '' : '<div class="form-text" ' . DadoPessoal::ATRIBUTO . '>'
            . Text::sprintf('COM_CENTRO_VISITANTE_CPF_GRAVADO', $texto($valores, 'cpf_gravado')) . '</div>'),
        'primeira_vez' => fn (): string => '<fieldset class="escolha escolha--lado"><legend>'
            . ($desenho?->rotulo('primeira_vez', 'COM_CENTRO_VISITANTE_PRIMEIRA_VEZ')
                ?? Text::_('COM_CENTRO_VISITANTE_PRIMEIRA_VEZ'))
            . '</legend>' . $simNao . '</fieldset>',
    ];
    $campos = $desenho?->campos('visitantes', $trechos)
        ?? implode('', array_map(static fn (Closure $trecho): string => $trecho(), $trechos));

    return '<fieldset class="card card-body mb-2 centro-visitante" data-visitante><legend class="h6">'
        . Text::_('COM_CENTRO_VISITANTE') . '</legend>'
        . '<input type="hidden" name="jform[visitantes][' . $indice . '][id]" value="' . $texto($valores, 'id') . '">'
        . $campos
        . '<button type="button" class="btn btn-link p-0 align-self-start" data-remover-visitante>'
        . Text::_('COM_CENTRO_VISITANTE_REMOVER') . '</button></fieldset>';
};
?>
<h2><?php echo $desenho === null ? Text::_('COM_CENTRO_VISITANTES')
    : $desenho->tituloDoBloco('visitantes', Text::_('COM_CENTRO_VISITANTES')); ?></h2>
<?php echo $desenho?->introducaoDoBloco('visitantes'); ?><?php
// RN-183: "Pessoas previstas" abre o bloco no pedido; "Corrigir visitantes" não tem o campo.
echo ($this->desenho ?? null)?->campos('previstos', ['pessoas' => fn (): string => $this->tela->campo('pessoas')]);
?><p class="form-text"><?php echo Text::_('COM_CENTRO_VISITANTES_DICA'); ?></p>
<div data-visitantes data-proximo="<?php echo count($this->visitantes); ?>">
    <?php foreach ($this->visitantes as $indice => $valores) : ?>
        <?php echo $cartao((string) $indice, $valores); ?>
    <?php endforeach; ?>
</div>
<?php echo $erro('visitantes'); ?>
<template data-modelo-visitante><?php echo $cartao('__N__', []); ?></template>
<div class="d-flex gap-2 mb-2">
    <button type="button" class="btn btn-outline-primary" data-adicionar-visitante>
        <?php echo Text::_('COM_CENTRO_VISITANTE_ADICIONAR'); ?></button>
    <button type="button" class="btn btn-outline-primary" data-abrir-colar>
        <?php echo Text::_('COM_CENTRO_VISITANTES_COLAR'); ?></button>
</div>
<div class="centro-pedido__revela" data-colar hidden>
    <label for="centro-colar-lista"><?php echo Text::_('COM_CENTRO_VISITANTES_COLAR_DICA'); ?></label>
    <textarea class="form-control" id="centro-colar-lista" rows="5" data-captura="ocultar"></textarea>
    <p class="small" data-colar-aviso aria-live="polite"></p>
    <button type="button" class="btn btn-primary" data-colar-adicionar>
        <?php echo Text::_('COM_CENTRO_VISITANTES_COLAR_ADICIONAR'); ?></button>
</div>
<div class="escolha">
    <label class="escolha__item">
        <input type="checkbox" name="jform[visitantes_ciente]" id="jform_visitantes_ciente"
            value="1"<?php echo $this->visitantesCiente ? ' checked' : ''; ?>>
        <span class="escolha__texto"><?php echo Text::_('COM_CENTRO_VISITANTES_CIENTE'); ?></span>
    </label>
    <?php echo $erro('visitantes_ciente'); ?>
</div>
<?php // O evento inclui este arquivo da visita; o script vem pelo caminho, não por loadTemplate. ?>
<?php include __DIR__ . '/default_visitantes_script.php'; ?>
