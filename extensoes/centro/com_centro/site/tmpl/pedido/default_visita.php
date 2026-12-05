<?php

/**
 * Bloco "A visita" (tela 4, RN-26): um trecho por campo, desenhados na ordem da configuração (RN-114); o dependente
 * ("Qual é o objetivo?", "Qual projeto?") vai no trecho do campo de cima, que o abre (RN-117).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitas\PedidoDeVisita;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$desenho = $this->desenho;
/**
 * Lista em linhas ou em seleção, conforme o tamanho (RN-06): Tipo, Objetivo e Área de interesse (chamados 20 e 64).
 * Com $outra, termina com "Não está na lista" (RN-04).
 *
 * @param list<Opcao> $opcoes
 */
$escolha = function (string $nome, string $rotulo, array $opcoes, bool $outra = false) use ($tela, $desenho): string {
    $linhas = array_map(static fn (Opcao $opcao): array
        => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento], $opcoes);
    if ($outra) {
        $linhas[] = [
            'valor' => (string) PedidoDeVisita::NAO_ESTA_NA_LISTA,
            'texto' => Text::_('COM_CENTRO_NAO_ESTA_NA_LISTA'),
        ];
    }
    $texto = $desenho->texto($nome, $rotulo);

    return Escolha::campo($nome, $texto, $linhas, $tela->valor($nome), $desenho->vazio($nome, ''), $tela->erro($nome));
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
$organizacoes = function () use ($tela, $desenho): string {
    $escolhidas = array_map('intval', (array) $this->form->getValue('organizacoes', null, []));
    ob_start(); ?>
        <div class="control-group organizacoes" data-organizacoes
            data-tirar="<?php echo Text::_('COM_CENTRO_PEDIDO_TIRAR'); ?>">
            <?php // O asterisco é da regra "da lista ou digitada" (RN-05), não de um campo só. ?>
            <label for="jform_organizacoes"><?php
                echo $desenho->rotulo('organizacoes', 'COM_CENTRO_PEDIDO_ORGANIZACOES'); ?> *</label>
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
                => $escolha('objetivo_id', 'COM_CENTRO_PEDIDO_OBJETIVO', $this->objetivos, true),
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
