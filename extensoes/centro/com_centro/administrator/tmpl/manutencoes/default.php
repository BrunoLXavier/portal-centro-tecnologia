<?php

/** RF-14 (tela 8 do mockup da fase 2): pedidos de manutenção, com Urgente primeiro e os novos em destaque. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;
use Firjan\Component\Centro\Administrator\Model\ManutencoesModel;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Firjan\Component\Centro\Administrator\Helper\ColunasDaTabela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

ColunasDaTabela::usar();

/** @var \Firjan\Component\Centro\Administrator\View\Manutencoes\HtmlView $this */

$abrir = 'index.php?option=com_centro&view=manutencao&id=';
$filtros = $this->filtros;
$texto = static fn (string $prefixo, string $valor): string => Text::_($prefixo . strtoupper($valor));
$estados = [ManutencoesModel::ABERTOS => Text::_('COM_CENTRO_MANUTENCAO_ABERTOS')]
    + array_combine(
        array_map(static fn (EstadoManutencao $estado): string => $estado->value, EstadoManutencao::cases()),
        array_map(
            static fn (EstadoManutencao $estado): string => $texto('COM_CENTRO_MANUTENCAO_ESTADO_', $estado->value),
            EstadoManutencao::cases()
        )
    )
    + [ManutencoesModel::TODOS => Text::_('COM_CENTRO_MANUTENCAO_TODOS')];
$selecao = function (string $nome, string $rotulo, array $opcoes, string $atual): string {
    $html = '<label class="visually-hidden" for="filtro-' . $nome . '">' . Text::_($rotulo) . '</label>'
        . '<select id="filtro-' . $nome . '" name="' . $nome . '" class="form-select w-auto"'
        . ' onchange="this.form.submit()">';
    foreach ($opcoes as $valor => $nomeDaOpcao) {
        $html .= '<option value="' . $this->escape((string) $valor) . '"'
            . ((string) $valor === $atual ? ' selected' : '') . '>' . $this->escape($nomeDaOpcao) . '</option>';
    }

    return $html . '</select>';
};
$tipos = ['' => Text::_('COM_CENTRO_MANUTENCAO_TODOS_TIPOS')] + array_combine(
    array_map(static fn (TipoDeServico $tipo): string => $tipo->value, TipoDeServico::cases()),
    array_map(
        static fn (TipoDeServico $tipo): string => $texto('COM_CENTRO_MANUTENCAO_TIPO_', $tipo->value),
        TipoDeServico::cases()
    )
);
$prioridades = ['' => Text::_('COM_CENTRO_MANUTENCAO_TODAS_PRIORIDADES')] + array_combine(
    array_map(static fn (Prioridade $prioridade): string => $prioridade->value, Prioridade::cases()),
    array_map(
        static fn (Prioridade $prioridade): string => $texto('COM_CENTRO_MANUTENCAO_PRIORIDADE_', $prioridade->value),
        Prioridade::cases()
    )
);
$unidades = ['' => Text::_('COM_CENTRO_MANUTENCAO_TODAS_UNIDADES')];
foreach ($this->unidades as $unidade) {
    $unidades[(string) $unidade->id] = $unidade->nome;
}
?>
<?php // O formulário GET repete a view (seção 15 do AGENTS.md). ?>
<form action="<?php echo Route::_('index.php'); ?>" method="get" class="d-flex flex-wrap gap-2 mb-3">
    <input type="hidden" name="option" value="com_centro">
    <input type="hidden" name="view" value="manutencoes">
    <?php echo $selecao('estado', 'COM_CENTRO_MANUTENCAO_ESTADO', $estados, $filtros['estado'])
        . $selecao('tipo', 'COM_CENTRO_MANUTENCAO_TIPO', $tipos, $filtros['tipo'])
        . $selecao('prioridade', 'COM_CENTRO_MANUTENCAO_PRIORIDADE', $prioridades, $filtros['prioridade'])
        . $selecao('unidade', 'COM_CENTRO_SOLICITANTE_UNIDADE', $unidades, (string) ($filtros['unidade'] ?: ''));
    ?>
    <label class="visually-hidden" for="filtro-busca"><?php echo Text::_('COM_CENTRO_MANUTENCAO_BUSCAR'); ?></label>
    <input type="search" id="filtro-busca" name="busca" class="form-control w-auto"
        value="<?php echo $this->escape($filtros['busca']); ?>"
        placeholder="<?php echo Text::_('COM_CENTRO_MANUTENCAO_BUSCAR'); ?>">
    <button type="submit" class="btn btn-outline-primary">
        <?php echo Text::_('COM_CENTRO_MANUTENCAO_BUSCAR'); ?></button>
</form>
<?php if ($this->itens === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_MANUTENCOES_VAZIA'); ?></div>
<?php else : ?>
    <table class="table" id="centro-manutencoes" data-name="centro-manutencoes">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_MANUTENCOES'); ?></caption>
        <thead>
            <tr>
                <th scope="col" class="w-5"><?php echo Text::_('COM_CENTRO_MANUTENCAO_NUMERO_COLUNA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_PRIORIDADE'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ENVIADO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_DEMANDA'); ?></th>
                <th scope="col" data-centro-oculta><?php echo Text::_('COM_CENTRO_MANUTENCAO_TIPO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_SOLICITANTE_UNIDADE'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ESTADO'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->itens as $item) : ?>
                <?php // RF-14: o pedido novo fica em destaque até alguém abri-lo, como nas visitas. ?>
                <tr<?php echo $item->aberto_em === null ? ' class="table-primary"' : ''; ?>>
                    <td><?php echo (int) $item->id; ?></td>
                    <?php $urgente = $item->prioridade === Prioridade::Urgente->value; ?>
                    <td<?php echo $urgente ? ' class="text-danger fw-bold"' : ''; ?>>
                        <?php echo $texto('COM_CENTRO_MANUTENCAO_PRIORIDADE_', (string) $item->prioridade); ?></td>
                    <td><?php echo NoticiaenviadaModel::quando((string) $item->criado_em); ?></td>
                    <th scope="row">
                        <a href="<?php echo Route::_($abrir . (int) $item->id); ?>">
                            <?php echo $this->escape(mb_strimwidth((string) $item->descricao, 0, 80, '…')); ?></a>
                        <div class="small text-muted fw-normal" data-captura="ocultar">
                            <?php echo $this->escape((string) $item->nome); ?></div>
                    </th>
                    <td><?php echo $texto('COM_CENTRO_MANUTENCAO_TIPO_', (string) $item->tipo); ?></td>
                    <td><?php echo $this->escape((string) $item->unidade); ?></td>
                    <td><?php echo $texto('COM_CENTRO_MANUTENCAO_ESTADO_', (string) $item->estado); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php echo ColunasDaTabela::padrao('centro-manutencoes'); ?>
    <?php echo $this->paginas?->getListFooter(); ?>
<?php endif; ?>
<?php echo OpcoesDaTela::painel('manutencao'); ?>
