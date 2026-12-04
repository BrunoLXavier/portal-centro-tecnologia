<?php

/** Tela 9: visitas, com filtros, ações em lote, pedidos novos em destaque e conflitos (RN-16). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Administrator\Model\VisitasModel;
use Firjan\Component\Centro\Administrator\View\Visitas\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var HtmlView $this */

$cores = ['solicitada' => 'bg-info text-dark', 'aprovada' => 'bg-success', 'realizada' => 'bg-secondary',
    'recusada' => 'bg-danger', 'cancelada' => 'bg-warning text-dark'];
$selecionado = fn (string $filtro, string $valor): string
    => (string) $this->filtros[$filtro] === $valor ? ' selected' : '';
$juntar = static fn (?string ...$partes): string => implode(', ', array_filter($partes));
$periodo = static fn (object $visita): string => VisitasModel::periodoEmUmaLinha($visita);
// RN-17: o evento aparece pelo nome; a visita, pelas organizações.
$titulo = static fn (object $visita): string => $visita->natureza === 'evento'
    ? (string) $visita->evento_nome : OrganizacoesDaVisita::juntar($visita->organizacao);
$novos = count(array_filter($this->linhas, HtmlView::ehNovo(...)));
$editar = 'index.php?option=com_centro&task=visita.edit&id=';
// Recusar e cancelar pedem o motivo numa janela antes de enviar (RN-11).
$this->getDocument()->getWebAssetManager()->useScript('core')->useScript('multiselect')->addInlineScript(<<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const janela = document.getElementById('centro-motivo');
    const escolha = document.getElementById('centro-motivo-escolha');
    const enviar = Joomla.submitbutton;
    Joomla.submitbutton = (tarefa) => {
        if (tarefa !== 'visitas.recusar' && tarefa !== 'visitas.cancelar') {
            enviar(tarefa);
            return;
        }
        janela.dataset.tarefa = tarefa;
        janela.querySelector('h2').textContent = tarefa === 'visitas.recusar'
            ? janela.dataset.tituloRecusar : janela.dataset.tituloCancelar;
        escolha.disabled = false;
        escolha.value = '';
        janela.showModal();
    };
    janela.querySelector('[data-motivo-voltar]').addEventListener('click', () => {
        escolha.disabled = true;
        janela.close();
    });
    janela.querySelector('[data-motivo-confirmar]').addEventListener('click', () => {
        if (escolha.reportValidity()) {
            Joomla.submitform(janela.dataset.tarefa);
        }
    });
    janela.addEventListener('cancel', () => { escolha.disabled = true; });
});
JS);
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=visitas'); ?>" method="post"
    name="adminForm" id="adminForm">
    <div class="d-flex flex-wrap gap-2 mb-3" role="search">
        <label class="visually-hidden" for="filtro-periodo"><?php echo Text::_('COM_CENTRO_FILTRO_PERIODO'); ?></label>
        <select id="filtro-periodo" name="periodo" class="form-select w-auto" onchange="this.form.submit()">
            <?php foreach (VisitasModel::PERIODOS as $umPeriodo) : ?>
                <option value="<?php echo $umPeriodo; ?>"<?php echo $selecionado('periodo', $umPeriodo); ?>>
                    <?php echo Text::_('COM_CENTRO_PERIODO_' . strtoupper($umPeriodo)); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="filtro-sala"><?php echo Text::_('COM_CENTRO_VISITA_SALA'); ?></label>
        <select id="filtro-sala" name="sala" class="form-select w-auto" onchange="this.form.submit()">
            <option value="0"><?php echo Text::_('COM_CENTRO_TODAS_AS_SALAS'); ?></option>
            <?php foreach ($this->salas as $sala) : ?>
                <option value="<?php echo $sala->id; ?>"<?php echo $selecionado('sala', (string) $sala->id); ?>>
                    <?php echo $this->escape($sala->nome); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="filtro-estado"><?php echo Text::_('COM_CENTRO_VISITA_ESTADO'); ?></label>
        <select id="filtro-estado" name="estado" class="form-select w-auto" onchange="this.form.submit()">
            <option value=""><?php echo Text::_('COM_CENTRO_TODOS_OS_ESTADOS'); ?></option>
            <?php foreach (EstadoVisita::cases() as $estado) : ?>
                <option value="<?php echo $estado->value; ?>"<?php echo $selecionado('estado', $estado->value); ?>>
                    <?php echo Text::_('COM_CENTRO_ESTADO_' . strtoupper($estado->value)); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="filtro-origem"><?php echo Text::_('COM_CENTRO_VISITA_ORIGEM'); ?></label>
        <select id="filtro-origem" name="origem" class="form-select w-auto" onchange="this.form.submit()">
            <option value=""><?php echo Text::_('COM_CENTRO_TODAS_AS_ORIGENS'); ?></option>
            <?php foreach (['site', 'administracao'] as $origem) : ?>
                <option value="<?php echo $origem; ?>"<?php echo $selecionado('origem', $origem); ?>>
                    <?php echo Text::_('COM_CENTRO_ORIGEM_' . strtoupper($origem)); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="filtro-natureza">
            <?php echo Text::_('COM_CENTRO_VISITA_NATUREZA'); ?></label>
        <select id="filtro-natureza" name="natureza" class="form-select w-auto" onchange="this.form.submit()">
            <option value=""><?php echo Text::_('COM_CENTRO_TODAS_AS_NATUREZAS'); ?></option>
            <?php foreach (NaturezaPedido::cases() as $natureza) : ?>
                <option value="<?php echo $natureza->value; ?>"
                    <?php echo $selecionado('natureza', $natureza->value); ?>>
                    <?php echo Text::_('COM_CENTRO_NATUREZA_' . strtoupper($natureza->value)); ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="filtro-conflito">
            <?php echo Text::_('COM_CENTRO_SO_COM_CONFLITO'); ?></label>
        <select id="filtro-conflito" name="conflito" class="form-select w-auto" onchange="this.form.submit()">
            <option value="0"><?php echo Text::_('COM_CENTRO_SO_COM_CONFLITO_NAO'); ?></option>
            <option value="1"<?php echo $selecionado('conflito', '1'); ?>>
                <?php echo Text::_('COM_CENTRO_SO_COM_CONFLITO_SIM'); ?></option>
        </select>
        <div class="input-group flex-grow-1 w-auto">
            <label class="visually-hidden" for="filtro-busca"><?php echo Text::_('COM_CENTRO_BUSCAR'); ?></label>
            <input type="search" id="filtro-busca" name="busca" class="form-control"
                value="<?php echo $this->escape($this->filtros['busca']); ?>"
                placeholder="<?php echo Text::_('COM_CENTRO_BUSCAR'); ?>">
            <button type="submit" class="btn btn-primary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button>
        </div>
    </div>

    <?php if ($this->linhas === []) : ?>
        <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_SEM_VISITAS'); ?></div>
    <?php else : ?>
        <table class="table" id="visitasList">
            <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_VISITAS'); ?></caption>
            <thead>
                <tr>
                    <td class="w-1 text-center"><?php echo HTMLHelper::_('grid.checkall'); ?></td>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_PERIODO'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_NATUREZA'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_EVENTO_OU_EMPRESA'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_SALA'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_DEMANDANTE'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_ORIGEM'); ?></th>
                    <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_ESTADO'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($this->linhas as $i => $linha) : ?>
                    <?php
                    $novo = HtmlView::ehNovo($linha);
                    $classes = trim(($linha->conflitos !== [] ? 'table-warning' : '') . ($novo ? ' fw-bold' : ''));
                    ?>
                    <tr class="<?php echo $classes; ?>">
                        <td class="text-center">
                            <?php
                            $nomes = $titulo($linha);
                            echo HTMLHelper::_('grid.id', $i, $linha->id, false, 'cid', 'cb', $nomes);
                            ?>
                        </td>
                        <td class="text-nowrap"><?php echo $this->escape($periodo($linha)); ?></td>
                        <td><?php echo Text::_('COM_CENTRO_NATUREZA_' . strtoupper($linha->natureza)); ?></td>
                        <th scope="row" class="<?php echo $novo ? '' : 'fw-normal'; ?>">
                            <?php if ($novo) : ?>
                                <span class="badge bg-info text-dark me-1">
                                    <?php echo Text::_('COM_CENTRO_NOVO'); ?></span>
                            <?php endif; ?>
                            <?php if ($this->podeGerir) : ?>
                                <a href="<?php echo Route::_($editar . $linha->id); ?>">
                                    <?php echo $this->escape($nomes); ?></a>
                            <?php else : ?>
                                <?php echo $this->escape($nomes); ?>
                            <?php endif; ?>
                            <?php foreach ($linha->conflitos as $outra) : ?>
                                <div class="small text-danger-emphasis fw-semibold">
                                    <?php echo $this->escape(Text::sprintf(
                                        'COM_CENTRO_CONFLITO_COM',
                                        $titulo($outra),
                                        $periodo($outra)
                                    )); ?></div>
                            <?php endforeach; ?>
                        </th>
                        <td><?php echo $this->escape($linha->sala === null
                            ? Text::_('COM_CENTRO_SEM_PREFERENCIA')
                            : $juntar($linha->sala, $linha->andar)); ?></td>
                        <td><?php echo $this->escape($juntar($linha->demandante, $linha->cargo)); ?></td>
                        <td><?php echo Text::_('COM_CENTRO_ORIGEM_' . strtoupper($linha->origem)); ?></td>
                        <td><span class="badge <?php echo $cores[$linha->estado] ?? 'bg-secondary'; ?>">
                            <?php echo Text::_('COM_CENTRO_ESTADO_' . strtoupper($linha->estado)); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    <p class="small text-muted"><?php echo Text::plural('COM_CENTRO_N_VISITAS_NO_PERIODO', count($this->linhas)); ?>
        <?php echo $novos > 0 ? Text::plural('COM_CENTRO_N_PEDIDOS_NOVOS', $novos) : ''; ?></p>

    <dialog id="centro-motivo" class="p-4 border rounded" aria-labelledby="centro-motivo-titulo"
        data-titulo-recusar="<?php echo $this->escape(Text::_('COM_CENTRO_RECUSAR_VISITAS')); ?>"
        data-titulo-cancelar="<?php echo $this->escape(Text::_('COM_CENTRO_CANCELAR_VISITAS')); ?>">
        <h2 id="centro-motivo-titulo" class="h4"></h2>
        <label for="centro-motivo-escolha" class="form-label"><?php echo Text::_('COM_CENTRO_VISITA_MOTIVO'); ?></label>
        <select id="centro-motivo-escolha" name="motivo_id" class="form-select mb-3" required disabled>
            <option value=""><?php echo Text::_('COM_CENTRO_SELECIONE'); ?></option>
            <?php foreach ($this->motivos as $motivo) : ?>
                <option value="<?php echo $motivo->id; ?>"><?php echo $this->escape($motivo->nome); ?></option>
            <?php endforeach; ?>
        </select>
        <div class="d-flex gap-2 justify-content-end">
            <button type="button" class="btn btn-secondary" data-motivo-voltar>
                <?php echo Text::_('COM_CENTRO_VOLTAR'); ?></button>
            <button type="button" class="btn btn-danger" data-motivo-confirmar>
                <?php echo Text::_('COM_CENTRO_CONFIRMAR'); ?></button>
        </div>
    </dialog>

    <input type="hidden" name="task" value="">
    <input type="hidden" name="boxchecked" value="0">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
