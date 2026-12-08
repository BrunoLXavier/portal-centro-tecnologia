<?php

/**
 * Bloco "Apoio do prédio", igual em visita e evento (tela 3 do mockup dos formulários, RN-28): estacionamento,
 * alimentação e os dados contábeis. A sala e as pessoas foram para Espaço e Visitantes (RN-183).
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
// RN-180: a alimentação "Outro" também pede os dados contábeis.
$pedemContabeis = $this->escape((string) json_encode([...$this->alimentacoesComContabeis, RespostaOutro::VALOR]));
$outro = OpcaoOutro::linha();
$contabeis = static fn (string $campo): string
    => '<div class="centro-pedido__revela" data-contabeis="' . $pedemContabeis . '">' . $campo . '</div>';
// RN-148: a lista com "Outro" e o texto dele logo abaixo; com a lista vazia, o texto digitado (RN-137).
$contabil = function (string $campo, string $rotulo, array $opcoes) use ($tela, $outro): string {
    if ($opcoes === []) {
        return $tela->campo($campo);
    }
    $opcoes[] = $outro;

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
