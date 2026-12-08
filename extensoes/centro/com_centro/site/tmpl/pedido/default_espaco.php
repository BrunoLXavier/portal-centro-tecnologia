<?php

/**
 * Bloco "Espaço" de visita e evento (RN-183): a sala com as ocupadas marcadas (chamado 22), a ficha (RN-47) e o
 * "Outro" (RN-180), e, na visita, os laboratórios.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Site\Helper\OpcaoOutro;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$outro = OpcaoOutro::linha();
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
?>
<h2><?php echo $this->desenho->tituloDoBloco('espaco', Text::_('COM_CENTRO_PEDIDO_ESPACO')); ?></h2>
<?php echo $this->desenho->introducaoDoBloco('espaco') . $this->desenho->campos('espaco', [
    'sala_id' => function () use ($tela, $marcado, $fichaDaSala, $rotuloDaSala, $outro): string {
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
    // Só a visita tem laboratórios; no evento, o catálogo não tem o campo e o trecho não roda.
    'laboratorios' => fn (): string => $tela->varias(
        'laboratorios',
        'COM_CENTRO_PEDIDO_LABORATORIOS',
        $this->laboratorios,
        'COM_CENTRO_PEDIDO_LABORATORIOS_DICA'
    ),
]);
