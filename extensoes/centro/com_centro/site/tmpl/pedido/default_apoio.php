<?php

/**
 * Bloco "Apoio do prédio", igual em visita e evento (tela 3 do mockup dos formulários, RN-28): sala com as ocupadas
 * marcadas (chamado 22) e a ficha (RN-47), pessoas, estacionamento e alimentação, que aparece com ou sem sala.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Firjan\Component\Centro\Site\Helper\AjudaNoCampo;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Firjan\Component\Centro\Site\Helper\OpcaoOutro;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$marcado = static fn (string $valor): string => $tela->valor('sala_id') === $valor ? ' checked' : '';
// Ficha da sala (RN-47): área e lugares; o endereço só quando a sala fica fora do Parque. Aparece na escolhida.
$fichaDaSala = function (int $sala): string {
    $detalhes = $this->detalhesDasSalas[$sala] ?? ['area' => null, 'lugares' => null, 'endereco' => ''];
    $medidas = array_filter([
        $detalhes['area'] === null ? '' : Text::sprintf('COM_CENTRO_SALA_AREA', $detalhes['area']),
        $detalhes['lugares'] === null ? '' : Text::plural('COM_CENTRO_SALA_LUGARES', $detalhes['lugares']),
    ]);
    $linhas = array_filter([implode(' · ', $medidas), $detalhes['endereco']]);

    return $linhas === [] ? '' : '<small class="sala__ficha">'
        . implode('<br>', array_map($this->escape(...), $linhas)) . '</small>';
};
$rotuloDaSala = static fn (Opcao $sala): string
    => $sala->complemento === null ? $sala->nome : "{$sala->nome}, {$sala->complemento}";
// RN-180: a alimentação "Outro" também pede os dados contábeis.
$pedemContabeis = $this->escape((string) json_encode([...$this->alimentacoesComContabeis, RespostaOutro::VALOR]));
$outro = OpcaoOutro::linha();
$contabeis = static fn (string $campo): string
    => '<div class="centro-pedido__revela" data-contabeis="' . $pedemContabeis . '">' . $campo . '</div>';
// RN-148: a lista com "Outro" e o texto dele logo abaixo; com a lista vazia, o texto digitado (RN-137).
$contabil = function (string $campo, string $rotulo, array $opcoes) use ($tela): string {
    if ($opcoes === []) {
        return $tela->campo($campo);
    }
    $opcoes[] = ['valor' => 'outro', 'texto' => Text::_('COM_CENTRO_ADM_OUTRO')];

    return Escolha::emSelecao(
        $campo,
        $this->desenho->texto($campo, $rotulo),
        $opcoes,
        $tela->valor($campo),
        $tela->erro($campo)
    ) . '<div class="centro-pedido__revela" data-outro-de="jform_' . $campo . '">'
        . $tela->campo($campo . '_outro') . '</div>';
};
$alimentacoes = array_map(
    static fn (Opcao $opcao): array
        => ['valor' => (string) $opcao->id, 'texto' => $opcao->nome, 'definicao' => $opcao->complemento],
    $this->alimentacoes
);
?>
<h2><?php echo $this->desenho->tituloDoBloco('apoio', Text::_('COM_CENTRO_PEDIDO_APOIO')); ?></h2>
<?php echo $this->desenho->introducaoDoBloco('apoio') . $this->desenho->campos('apoio', [
    'sala_id' => function () use ($tela, $marcado, $fichaDaSala, $rotuloDaSala): string {
        ob_start(); ?>
<fieldset class="escolha">
    <legend><?php echo $this->desenho->rotulo('sala_id', 'COM_CENTRO_PEDIDO_SALA'); ?></legend>
    <label class="escolha__item">
        <input type="radio" name="jform[sala_id]" value=""<?php echo $marcado(''); ?>>
        <span class="escolha__texto escolha__nome"><?php echo Text::_('COM_CENTRO_SEM_PREFERENCIA'); ?></span>
        <span class="escolha__ocupada"></span>
    </label>
        <?php foreach ($this->salas as $sala) : ?>
        <label class="escolha__item">
            <input type="radio" name="jform[sala_id]" value="<?php echo (int) $sala->id; ?>"
                <?php echo $marcado((string) $sala->id); ?>>
            <span class="escolha__texto escolha__nome"><?php echo $this->escape($rotuloDaSala($sala)); ?>
                <?php echo $fichaDaSala((int) $sala->id); ?></span>
            <span class="escolha__ocupada"></span>
        </label>
        <?php endforeach; ?>
        <?php // RN-180: "Outro" é um local fora da lista, sem ficha e sem conferência de conflito. ?>
    <label class="escolha__item">
        <input type="radio" name="jform[sala_id]" value="<?php echo $outro['valor']; ?>"
            <?php echo $marcado($outro['valor']); ?>>
        <span class="escolha__texto escolha__nome"><?php echo $this->escape($outro['texto']); ?>
            <small class="escolha__definicao"><?php echo $this->escape($outro['definicao']); ?></small></span>
        <span class="escolha__ocupada"></span>
    </label>
    <p class="escolha__aviso" id="aviso-sala" aria-live="polite"></p>
        <?php echo $tela->erro('sala_id') . $tela->outro('sala_id', Lista::Salas); ?>
</fieldset>
        <?php if ($this->conflitos !== []) : ?>
    <div class="alert alert-warning" role="alert">
                <?php foreach ($this->conflitos as $visita) : ?>
            <p class="mb-1"><?php echo $this->escape(Text::sprintf(
                'COM_CENTRO_PEDIDO_CONFLITO',
                $visita['sala'],
                $visita['inicio'],
                $visita['fim']
            )); ?></p>
                <?php endforeach; ?>
        <p class="mb-2"><?php echo Text::_('COM_CENTRO_PEDIDO_CONFLITO_PODE_ENVIAR'); ?></p>
        <button type="submit" class="btn btn-warning" name="jform[enviar_mesmo_assim]" value="1">
                    <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR_MESMO_ASSIM'); ?></button>
    </div>
        <?php endif; ?>
        <?php return (string) ob_get_clean();
    },
    'pessoas' => fn (): string => $tela->campo('pessoas'),
    'estacionamento' => fn (): string => $tela->simNao('estacionamento', 'COM_CENTRO_PEDIDO_ESTACIONAMENTO', false),
    'placas' => fn (): string => '<div class="centro-pedido__revela" data-revela="estacionamento">'
        . $tela->campo('placas') . '<p class="form-text mt-0">'
        . $this->desenho->ajuda('placas', 'COM_CENTRO_PEDIDO_PLACAS_DICA') . '</p></div>',
    'alimentacao_id' => fn (): string => AjudaNoCampo::por(Escolha::campo(
        'alimentacao_id',
        $this->desenho->texto('alimentacao_id', 'COM_CENTRO_PEDIDO_ALIMENTACAO'),
        [...$alimentacoes, $outro],
        $tela->valor('alimentacao_id'),
        $this->desenho->vazio('alimentacao_id', Text::_('COM_CENTRO_PEDIDO_SEM_ALIMENTACAO')),
        $tela->erro('alimentacao_id')
    ), $tela->outro('alimentacao_id', Lista::Alimentacao)),
    // RN-137, RN-148: os três dados contábeis abrem com a alimentação que os pede, um abaixo do outro.
    'centro_custo' => fn (): string => $contabeis(($this->centrosDeCusto === [] ? $tela->campo('centro_custo')
        : '<div data-centros-de-custo>'
            . $contabil('centro_custo', 'COM_CENTRO_PEDIDO_CENTRO_CUSTO', $this->centrosDeCusto) . '</div>')
        . '<p class="form-text mt-0">'
        . $this->desenho->ajuda('centro_custo', 'COM_CENTRO_PEDIDO_CENTRO_CUSTO_DICA') . '</p>'),
    'item_contabil' => fn (): string => $contabeis($contabil(
        'item_contabil',
        'COM_CENTRO_PEDIDO_ITEM_CONTABIL',
        $this->listasContabeis['item_contabil'] ?? []
    )),
    'classe_valor' => fn (): string => $contabeis($contabil(
        'classe_valor',
        'COM_CENTRO_PEDIDO_CLASSE_VALOR',
        $this->listasContabeis['classe_valor'] ?? []
    )),
]); ?>
