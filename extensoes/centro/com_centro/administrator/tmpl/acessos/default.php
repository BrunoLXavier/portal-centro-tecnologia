<?php

/** RF-55 (tela 9 do mockup da fase 3): pedidos de acesso, do mais novo ao mais antigo, com os novos em destaque. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Firjan\Component\Centro\Administrator\Dominio\Acesso\EstadoAcesso;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Firjan\Component\Centro\Administrator\Dominio\Pessoas\Cpf;
use Firjan\Component\Centro\Administrator\Model\AcessosModel;
use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Firjan\Component\Centro\Administrator\Helper\ColunasDaTabela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

ColunasDaTabela::usar();

/** @var \Firjan\Component\Centro\Administrator\View\Acessos\HtmlView $this */

$abrir = 'index.php?option=com_centro&view=acesso&id=';
$filtros = $this->filtros;
$estado = static fn (string $valor): string => Text::_('COM_CENTRO_ACESSO_ESTADO_' . strtoupper($valor));
$estados = [AcessosModel::ABERTOS => Text::_('COM_CENTRO_MANUTENCAO_ABERTOS')];
foreach (EstadoAcesso::cases() as $caso) {
    $estados[$caso->value] = $estado($caso->value);
}
$estados[AcessosModel::TODOS] = Text::_('COM_CENTRO_MANUTENCAO_TODOS');
$daLista = static function (string $vazio, array $opcoes): array {
    $lista = ['' => Text::_($vazio)];
    foreach ($opcoes as $opcao) {
        /** @var Opcao $opcao */
        $lista[(string) $opcao->id] = $opcao->nome;
    }

    return $lista;
};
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
    <input type="hidden" name="view" value="acessos">
    <?php echo $selecao('estado', 'COM_CENTRO_MANUTENCAO_ESTADO', $estados, $filtros['estado'])
        . $selecao(
            'area',
            'COM_CENTRO_ACESSO_AREA',
            $daLista('COM_CENTRO_ACESSO_TODAS_AREAS', $this->areas),
            (string) ($filtros['area'] ?: '')
        )
        . $selecao(
            'contratacao',
            'COM_CENTRO_ACESSO_CONTRATACAO',
            $daLista('COM_CENTRO_ACESSO_TODAS_CONTRATACOES', $this->contratacoes),
            (string) ($filtros['contratacao'] ?: '')
        ); ?>
    <label class="visually-hidden" for="filtro-busca"><?php echo Text::_('COM_CENTRO_ACESSO_BUSCAR'); ?></label>
    <input type="search" id="filtro-busca" name="busca" class="form-control w-auto" autocomplete="off"
        value="<?php echo $this->escape($filtros['busca']); ?>"
        placeholder="<?php echo Text::_('COM_CENTRO_ACESSO_BUSCAR'); ?>">
    <button type="submit" class="btn btn-outline-primary">
        <?php echo Text::_('COM_CENTRO_MANUTENCAO_BUSCAR'); ?></button>
</form>
<?php if ($this->itens === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_ACESSOS_VAZIA'); ?></div>
<?php else : ?>
    <table class="table" id="centro-acessos" data-name="centro-acessos">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_ACESSOS'); ?></caption>
        <thead>
            <tr>
                <th scope="col" class="w-5"><?php echo Text::_('COM_CENTRO_MANUTENCAO_NUMERO_COLUNA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ENVIADO'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_ACESSO_QUEM_RECEBE'); ?></th>
                <th scope="col" data-centro-oculta><?php echo Text::_('COM_CENTRO_ACESSO_CPF'); ?></th>
                <th scope="col" data-centro-oculta><?php echo Text::_('COM_CENTRO_ACESSO_CRACHA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_ACESSO_AREA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ESTADO'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->itens as $item) : ?>
                <?php // RF-55: o pedido novo fica em destaque até a segurança abri-lo. ?>
                <tr<?php echo $item->aberto_em === null ? ' class="table-primary"' : ''; ?>>
                    <td><?php echo (int) $item->id; ?></td>
                    <td><?php echo NoticiaenviadaModel::quando((string) $item->criado_em); ?></td>
                    <th scope="row">
                        <a href="<?php echo Route::_($abrir . (int) $item->id); ?>">
                            <?php echo DadoPessoal::marcar($this->escape((string) $item->recebe_nome)); ?></a>
                        <div class="small text-muted fw-normal">
                            <?php echo $this->escape((string) $item->contratacao); ?>
                            <?php if ($item->nome !== $item->recebe_nome) : ?>
                                <?php $porQuem = DadoPessoal::marcar($this->escape((string) $item->nome)); ?>
                                · <?php echo Text::sprintf('COM_CENTRO_ACESSO_PEDIDO_POR', $porQuem); ?>
                            <?php endif; ?></div>
                    </th>
                    <td data-captura="ocultar"><?php echo $item->cpf_finais === null ? '—'
                        : $this->escape(Cpf::mascaraDosFinais((string) $item->cpf_finais)); ?></td>
                    <td><?php echo $this->escape((string) $item->cracha); ?></td>
                    <td><?php echo $this->escape((string) $item->area); ?></td>
                    <td><?php echo $estado((string) $item->estado); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php echo ColunasDaTabela::padrao('centro-acessos'); ?>
    <?php echo $this->paginas?->getListFooter(); ?>
<?php endif; ?>
<?php echo OpcoesDaTela::painel('acesso'); ?>
