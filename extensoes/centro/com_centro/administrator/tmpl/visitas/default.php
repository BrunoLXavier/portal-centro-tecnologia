<?php

/**
 * Tela 9: visitas, com filtros, ações em lote, pedidos novos em destaque e conflitos (RN-16), agrupadas por dia e
 * navegadas por semana (RN-166).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\EstadoVisita;
use Firjan\Component\Centro\Administrator\Dominio\Visitas\NaturezaPedido;
use Firjan\Component\Centro\Administrator\Model\VisitasModel;
use Firjan\Component\Centro\Administrator\View\Visitas\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var HtmlView $this */

$selecionado = fn (string $filtro, string $valor): string
    => (string) $this->filtros[$filtro] === $valor ? ' selected' : '';
$novos = count(array_filter($this->linhas, HtmlView::ehNovo(...)));
// Recusar e cancelar pedem o motivo numa janela antes de enviar (RN-11).
$this->getDocument()->getWebAssetManager()->useScript('core')->useScript('multiselect')
    ->registerAndUseScript('com_centro.conflito', 'com_centro/conflito.js', [], ['defer' => true])
    ->addInlineScript(<<<'JS'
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
    <?php if ($this->filtros['periodo'] === 'semana') : ?>
    <nav class="centro-semana" aria-label="<?php echo Text::_('COM_CENTRO_FILTRO_PERIODO'); ?>">
        <a class="btn btn-sm btn-outline-secondary"
            href="<?php echo $this->semanaEm($this->segunda->modify('-7 days')); ?>">
            <?php echo Text::_('COM_CENTRO_SEMANA_ANTERIOR'); ?></a>
        <h2 class="h4"><?php echo $this->escape($this->semanaPorExtenso()); ?></h2>
        <a class="btn btn-sm btn-outline-secondary"
            href="<?php echo $this->semanaEm($this->segunda->modify('+7 days')); ?>">
            <?php echo Text::_('COM_CENTRO_SEMANA_PROXIMA'); ?></a>
        <?php if (!$this->naSemanaDeHoje) : ?>
        <a class="btn btn-sm btn-outline-secondary" href="<?php echo $this->semanaEm(null); ?>">
            <?php echo Text::_('COM_CENTRO_SEMANA_ESTA'); ?></a>
        <?php endif; ?>
    </nav>
    <?php endif; ?>
    <div class="d-flex flex-wrap gap-2 mb-3 align-items-center" role="search">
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
        <input type="hidden" name="conflito" value="0">
        <div class="form-check mb-0">
            <input type="checkbox" class="form-check-input" id="filtro-conflito" name="conflito" value="1"
                <?php echo $this->filtros['conflito'] === 1 ? 'checked' : ''; ?> onchange="this.form.submit()">
            <label class="form-check-label" for="filtro-conflito">
                <?php echo Text::_('COM_CENTRO_SO_COM_CONFLITO'); ?></label>
        </div>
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
        <?php if ($this->podeGerir) : ?>
        <p class="form-check centro-dias__marcar">
            <?php echo HTMLHelper::_('grid.checkall'); ?>
            <span class="form-check-label"><?php echo Text::_('COM_CENTRO_MARCAR_TODAS'); ?></span>
        </p>
        <?php endif; ?>
        <?php foreach ($this->dias as $data => $dia) :
            $this->dia = $dia;
            ?>
            <section class="centro-dia" aria-labelledby="centro-dia-<?php echo $data; ?>">
                <h3 id="centro-dia-<?php echo $data; ?>"><?php echo $this->escape(HtmlView::tituloDoDia($data)); ?>
                    <small><?php echo HtmlView::resumoDoDia($dia); ?></small></h3>
                <?php echo $this->loadTemplate('dia'); ?>
            </section>
        <?php endforeach; ?>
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
<?php echo OpcoesDaTela::painel('visitas'); ?>
