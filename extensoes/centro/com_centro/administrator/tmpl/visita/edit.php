<?php

/**
 * Tela 10: registrar ou editar visita (6.1, RN-16). RN-167: à esquerda, as abas Pedido, Solicitante, Apoio, Contábil
 * e Observações; à direita, parada, a decisão (estado, começa, termina, sala com o conflito, motivo, chegada).
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visita\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate')
    ->registerAndUseScript('com_centro.visita-edicao', 'com_centro/visita-edicao.js', [], ['defer' => true]);
$item = $this->item;
// RF-78: o texto do "Outro" abaixo do campo; o caso de uso o guardou com o nome do campo no site.
$doSite = ['tipo_solicitacao_id' => 'tipo_id'];
$campo = fn (string $nome): string => $this->form->renderField($nome)
    . $this->outros->nota($doSite[$nome] ?? $nome);
$campos = fn (string ...$nomes): string => implode('', array_map($campo, $nomes));
$aba = static fn (string $nome): string => HTMLHelper::_(
    'uitab.addTab',
    'visitaAbas',
    $nome,
    Text::_('COM_CENTRO_ABA_' . strtoupper($nome))
);
$fimDaAba = HTMLHelper::_('uitab.endTab');
$sugestoes = Route::_('index.php?option=com_centro&view=sugestoes');
// Texto digitado no "Outro" do Objetivo (RN-04, RN-179), com o caminho para a tela de sugestões.
$veioDaSugestao = fn (?string $texto): string => empty($texto) ? '' : '<p class="small text-muted">'
    . Text::sprintf('COM_CENTRO_VEIO_DE_NAO_ESTA_NA_LISTA', $this->escape($texto))
    . ' <a href="' . $sugestoes . '">' . Text::_('COM_CENTRO_TRANSFORMAR_EM_OPCAO') . '</a></p>';
// RN-148, RN-167: cada dado contábil num lugar só, a escolha da lista ou o texto digitado (visita-edicao.js).
$contabil = static fn (string $escolha, string $texto): string => '<div class="centro-contabil" data-contabil>'
    . $escolha . $texto . '</div>';
?>
<form action="<?php echo Route::_('index.php?option=com_centro&layout=edit&id=' . (int) $item->id); ?>"
    method="post" name="adminForm" id="visita-form" class="form-validate" data-visita-edicao
    data-texto-digitar="<?php echo $this->escape(Text::_('COM_CENTRO_CONTABIL_DIGITAR')); ?>"
    data-texto-escolher="<?php echo $this->escape(Text::_('COM_CENTRO_CONTABIL_ESCOLHER')); ?>"
    data-texto-erros="<?php echo $this->escape(Text::_('COM_CENTRO_ABA_COM_ERROS')); ?>">
    <div class="centro-duas">
        <div class="card centro-abas">
            <?php echo HTMLHelper::_('uitab.startTabSet', 'visitaAbas', ['active' => 'pedido', 'recall' => true]); ?>
            <?php echo $aba('pedido'); ?>
            <?php echo $campos('natureza', 'tipo_solicitacao_id', 'organizacoes', 'organizacoes_texto', 'evento_nome')
                . $campo('objetivo_id') . $veioDaSugestao($item->objetivo_texto ?? null); ?>
            <?php echo $campos(
                'area_interesse_id',
                'procedencia',
                'laboratorios',
                'evento_descricao',
                'evento_cronograma',
                'publicos',
                'necessidades'
            ); ?>
            <?php echo $this->loadTemplate('documentos'); ?>
            <?php echo $campo('projeto'); ?>
            <?php echo $fimDaAba . $aba('solicitante'); ?>
            <?php echo $campos('demandante', 'unidade_id'); ?>
            <?php // Unidade "Outra" (RN-56) ou gravada antes da lista mudar (chamado 59): o nome fica à vista. ?>
            <?php $unidadeAnterior = (string) ($item->unidade_nome ?? ''); ?>
            <?php if ($unidadeAnterior !== '' && (int) ($item->unidade_id ?? 0) === 0) : ?>
                <?php $anterior = Text::sprintf('COM_CENTRO_VISITA_UNIDADE_ANTERIOR', $unidadeAnterior); ?>
                <p class="small text-muted"><?php echo $this->escape($anterior); ?></p>
            <?php endif; ?>
            <?php echo $campos('cargo_id', 'email', 'telefone'); ?>
            <?php echo $fimDaAba . $aba('apoio'); ?>
            <?php echo $campos('iniciativa', 'pessoas', 'placas', 'alimentacao_id'); ?>
            <?php if (!empty($item->ciente_em)) : ?>
                <?php $ciente = HTMLHelper::_('date', $item->ciente_em, Text::_('COM_CENTRO_FORMATO_DATA_HORA')); ?>
                <p class="small text-muted"><?php echo Text::sprintf('COM_CENTRO_VISITA_CIENTE_EM', $ciente); ?></p>
            <?php endif; ?>
            <?php if ($this->visitantes !== []) : ?>
                <?php echo $fimDaAba . $aba('visitantes') . $this->loadTemplate('visitantes'); ?>
            <?php endif; ?>
            <?php echo $fimDaAba . $aba('contabil'); ?>
            <?php echo $contabil($campo('centro_custo_id'), $campo('centro_custo_texto'))
                . $contabil($campo('item_contabil_id'), $campo('item_contabil'))
                . $contabil($campo('classe_valor_id'), $campo('classe_valor'))
                . $campo('dados_contabeis'); ?>
            <?php echo $fimDaAba . $aba('observacoes'); ?>
            <?php echo $campo('observacoes'); ?>
            <?php echo $fimDaAba . HTMLHelper::_('uitab.endTabSet'); ?>
        </div>
        <?php echo $this->loadTemplate('decisao'); ?>
    </div>
    <?php echo $campos('id', 'salvar_mesmo_assim', 'objetivo_texto'); ?>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
