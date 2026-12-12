<?php

/** RF-60 (tela 9 do mockup da fase 5): pedidos administrativos, do mais novo ao mais antigo, os novos em destaque. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\TipoAdministrativo;
use Firjan\Component\Centro\Administrator\Model\AdministrativosModel;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Administrativos\HtmlView $this */

$filtros = $this->filtros;
$estado = static fn (string $valor): string => Text::_('COM_CENTRO_ADMINISTRATIVO_ESTADO_' . strtoupper($valor));
$tipo = static fn (string $valor): string => Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper($valor));
$estados = [AdministrativosModel::ABERTOS => Text::_('COM_CENTRO_MANUTENCAO_ABERTOS')];
foreach (EstadoAdministrativo::cases() as $caso) {
    $estados[$caso->value] = $estado($caso->value);
}
$estados[AdministrativosModel::TODOS] = Text::_('COM_CENTRO_MANUTENCAO_TODOS');
$tipos = ['' => Text::_('COM_CENTRO_ADMINISTRATIVO_TODOS_TIPOS')];
foreach (TipoAdministrativo::cases() as $caso) {
    $tipos[$caso->value] = $tipo($caso->value);
}
$coordenacoes = ['' => Text::_('COM_CENTRO_ADMINISTRATIVO_TODAS_COORDENACOES')];
foreach ($this->coordenacoes as $coordenacao) {
    $coordenacoes[$coordenacao] = $coordenacao;
}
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
?>
<?php // O formulário GET repete a view (seção 15 do AGENTS.md). ?>
<form action="<?php echo Route::_('index.php'); ?>" method="get" class="d-flex flex-wrap gap-2 mb-3">
    <input type="hidden" name="option" value="com_centro">
    <input type="hidden" name="view" value="administrativos">
    <?php echo $selecao('estado', 'COM_CENTRO_MANUTENCAO_ESTADO', $estados, $filtros['estado'])
        . $selecao('tipo', 'COM_CENTRO_ADM_TIPO', $tipos, $filtros['tipo'])
        . $selecao(
            'coordenacao',
            'COM_CENTRO_ADMINISTRATIVO_COORDENACAO',
            $coordenacoes,
            $filtros['coordenacao']
        ); ?>
    <label class="visually-hidden" for="filtro-busca"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVO_BUSCAR'); ?></label>
    <input type="search" id="filtro-busca" name="busca" class="form-control w-auto" autocomplete="off"
        value="<?php echo $this->escape($filtros['busca']); ?>"
        placeholder="<?php echo Text::_('COM_CENTRO_ADMINISTRATIVO_BUSCAR'); ?>">
    <button type="submit" class="btn btn-outline-primary">
        <?php echo Text::_('COM_CENTRO_MANUTENCAO_BUSCAR'); ?></button>
</form>
<?php if ($this->itens === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVOS_VAZIA'); ?></div>
<?php else : ?>
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVOS'); ?></caption>
        <thead>
            <tr>
                <th scope="col" class="w-5"><?php echo Text::_('COM_CENTRO_MANUTENCAO_NUMERO_COLUNA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ENVIADO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_ADM_TIPO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_SOLICITANTE'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_ADMINISTRATIVO_PLATAFORMA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ESTADO'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->itens as $item) : ?>
                <?php // RF-60: o pedido novo, ou corrigido, fica em destaque até alguém abri-lo. ?>
                <tr<?php echo $item->aberto_em === null ? ' class="table-primary"' : ''; ?>>
                    <td><?php echo (int) $item->id; ?></td>
                    <td><?php echo NoticiaenviadaModel::quando((string) $item->criado_em); ?></td>
                    <th scope="row">
                        <a href="<?php echo Route::_('index.php?option=com_centro&view=administrativo&id='
                            . (int) $item->id); ?>"><?php echo $tipo((string) $item->tipo); ?></a></th>
                    <td data-captura="ocultar"><?php echo $this->escape((string) $item->nome); ?></td>
                    <td><?php echo $this->escape((string) $item->coordenacao); ?></td>
                    <td><?php echo $estado((string) $item->estado); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php echo $this->paginas?->getListFooter(); ?>
<?php endif; ?>
<?php echo OpcoesDaTela::painel('administrativo'); ?>
