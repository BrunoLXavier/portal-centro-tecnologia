<?php

/**
 * Bloco "A visita" (tela 4, RN-26): um trecho por campo, desenhados na ordem da configuração (RN-114); o dependente
 * ("Qual é o objetivo?", "Qual projeto?") vai no trecho do campo de cima, que o abre (RN-117).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Site\Helper\AjudaNoCampo;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Firjan\Component\Centro\Site\Helper\OpcaoOutro;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$desenho = $this->desenho;
/**
 * Lista em linhas ou em seleção, conforme o tamanho (RN-06): Tipo, Objetivo e Área de interesse (chamados 20 e 64).
 * Todas terminam com "Outro" (RN-179): no Objetivo, ele abre o "Qual é o objetivo?" de sempre (RN-04); nas demais,
 * o texto do "Outro".
 *
 * @param list<Opcao> $opcoes
 */
$escolha = function (string $nome, string $rotulo, array $opcoes) use ($tela, $desenho): string {
    $linhas = array_map(static fn (Opcao $opcao): array
        => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento], $opcoes);
    $outro = OpcaoOutro::linha();
    $lista = PedidoDeVisita::OUTROS[$nome] ?? null;
    if ($lista === null) {
        $outro['valor'] = (string) PedidoDeVisita::NAO_ESTA_NA_LISTA;
    }
    $linhas[] = $outro;
    $texto = $desenho->texto($nome, $rotulo);
    $html = Escolha::campo($nome, $texto, $linhas, $tela->valor($nome), $desenho->vazio($nome, ''), $tela->erro($nome));

    return $lista === null ? $html : AjudaNoCampo::por($html, $tela->outro($nome, $lista));
};
// Origem e iniciativa: escolhas fixas, por serem binárias (RN-29).
$fixa = static function (string $nome, string $rotulo, array $valores) use ($tela, $desenho): string {
    $linhas = [];
    foreach ($valores as $valor => $texto) {
        $linhas[] = ['valor' => (string) $valor, 'texto' => Text::_($texto)];
    }
    $texto = $desenho->texto($nome, $rotulo);

    return Escolha::campo($nome, $texto, $linhas, $tela->valor($nome), $desenho->vazio($nome, ''), $tela->erro($nome));
};
// Organizações (RN-05, chamado 101): seleção múltipla com busca por digitação, pelo fancy-select do Joomla
// (Choices.js); cada escolhida vira uma etiqueta com ×. Sem JavaScript, fica a seleção múltipla comum.
$organizacoes = function () use ($tela, $desenho): string {
    $escolhidas = array_map('intval', (array) $this->form->getValue('organizacoes', null, []));
    Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
    Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');
    $this->getDocument()->getWebAssetManager()->usePreset('choicesjs')->useScript('webcomponent.field-fancy-select');
    ob_start(); ?>
        <div class="control-group organizacoes">
            <?php // O asterisco é da regra "da lista ou digitada" (RN-05), não de um campo só. ?>
            <label for="jform_organizacoes"><?php
                echo $desenho->rotulo('organizacoes', 'COM_CENTRO_PEDIDO_ORGANIZACOES'); ?> *</label>
            <joomla-field-fancy-select
                placeholder="<?php echo Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_BUSCA'); ?>">
                <select class="form-select" id="jform_organizacoes" name="jform[organizacoes][]" multiple>
                    <?php foreach ($this->organizacoes as $organizacao) : ?>
                        <?php $marcada = in_array((int) $organizacao->id, $escolhidas, true) ? ' selected' : ''; ?>
                        <option value="<?php echo (int) $organizacao->id; ?>"<?php echo $marcada; ?>>
                            <?php echo $this->escape($organizacao->nome); ?></option>
                    <?php endforeach; ?>
                </select>
            </joomla-field-fancy-select>
            <?php echo $tela->erro('organizacoes'); ?>
        </div>
    <?php return (string) ob_get_clean();
};
$organizacoesTexto = function () use ($tela, $desenho): string {
    ob_start(); ?>
        <div class="control-group">
            <label for="jform_organizacoes_texto">
                <?php echo $desenho->rotulo('organizacoes_texto', 'COM_CENTRO_PEDIDO_ORGANIZACOES_TEXTO'); ?></label>
            <textarea class="form-control" id="jform_organizacoes_texto" name="jform[organizacoes_texto]" rows="2"
                aria-describedby="organizacoes-dica"<?php
                echo rtrim(' ' . $desenho->atributos('organizacoes_texto', '')); ?>><?php
                echo $this->escape($tela->valor('organizacoes_texto')); ?></textarea>
            <div class="form-text" id="organizacoes-dica">
                <?php echo $desenho->ajuda('organizacoes_texto', 'COM_CENTRO_PEDIDO_ORGANIZACOES_DICA'); ?></div>
            <?php echo $tela->erro('organizacoes_texto'); ?>
        </div>
    <?php return (string) ob_get_clean();
};
?>
        <h2><?php echo $desenho->tituloDoBloco('a_visita', Text::_('COM_CENTRO_PEDIDO_A_VISITA')); ?></h2>
        <?php echo $desenho->introducaoDoBloco('a_visita') . $desenho->campos('a_visita', [
            'tipo_id' => fn (): string => $escolha('tipo_id', 'COM_CENTRO_PEDIDO_TIPO', $this->tipos),
            'organizacoes' => $organizacoes,
            'organizacoes_texto' => $organizacoesTexto,
            'procedencia' => fn (): string => $fixa('procedencia', 'COM_CENTRO_PEDIDO_PROCEDENCIA', [
                'nacional' => 'COM_CENTRO_PEDIDO_NACIONAL',
                'internacional' => 'COM_CENTRO_PEDIDO_INTERNACIONAL',
            ]),
            'area_interesse_id' => fn (): string
                => $escolha('area_interesse_id', 'COM_CENTRO_PEDIDO_AREA_INTERESSE', $this->areas),
            'objetivo_id' => fn (): string
                => $escolha('objetivo_id', 'COM_CENTRO_PEDIDO_OBJETIVO', $this->objetivos),
            'objetivo_texto' => fn (): string => $tela->campo('objetivo_texto'),
            'laboratorios' => fn (): string => $tela->varias(
                'laboratorios',
                'COM_CENTRO_PEDIDO_LABORATORIOS',
                $this->laboratorios,
                'COM_CENTRO_PEDIDO_LABORATORIOS_DICA'
            ),
            'de_projeto' => fn (): string => $tela->simNao('de_projeto', 'COM_CENTRO_PEDIDO_DE_PROJETO', false),
            'projeto' => fn (): string => '<div class="centro-pedido__revela" data-revela="de_projeto">'
                . $tela->campo('projeto') . '</div>',
            'iniciativa' => fn (): string => $fixa('iniciativa', 'COM_CENTRO_PEDIDO_INICIATIVA', [
                'interna' => 'COM_CENTRO_PEDIDO_INTERNA',
                'cliente' => 'COM_CENTRO_PEDIDO_CLIENTE',
            ]),
        ]); ?>
