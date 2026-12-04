<?php

/** Tela 10: registrar ou editar visita (6.1, RN-16). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Administrator\Model\VisitasModel;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visita\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$item = $this->item;
$campo = fn (string $nome): string => $this->form->renderField($nome);
$quando = static fn (string $utc): string => HTMLHelper::_('date', $utc, Text::_('COM_CENTRO_FORMATO_DATA_HORA'));
$sugestoes = Route::_('index.php?option=com_centro&view=sugestoes');
// Texto digitado em "Não está na lista" (RN-04), com o caminho para a tela de sugestões.
$veioDaSugestao = fn (?string $texto): string => empty($texto) ? '' : '<p class="small text-muted">'
    . Text::sprintf('COM_CENTRO_VEIO_DE_NAO_ESTA_NA_LISTA', $this->escape($texto))
    . ' <a href="' . $sugestoes . '">' . Text::_('COM_CENTRO_TRANSFORMAR_EM_OPCAO') . '</a></p>';
$emDuasColunas = static fn (string $esquerda, string $direita): string => '<div class="row"><div class="col-md-7">'
    . $esquerda . '</div><div class="col-md-5">' . $direita . '</div></div>';
$origem = match (true) {
    empty($item->id) => Text::_('COM_CENTRO_ORIGEM_ADMINISTRACAO_LONGA'),
    $item->origem === 'site' && $this->registradoPor === '' => Text::_('COM_CENTRO_ORIGEM_SITE_SEM_LOGIN'),
    $item->origem === 'site' => Text::sprintf('COM_CENTRO_ORIGEM_SITE_POR', $this->registradoPor),
    default => Text::sprintf('COM_CENTRO_ORIGEM_ADMINISTRACAO_POR', $this->registradoPor),
};
?>
<form action="<?php echo Route::_('index.php?option=com_centro&layout=edit&id=' . (int) $item->id); ?>"
    method="post" name="adminForm" id="visita-form" class="form-validate">
    <?php if ($this->conflitos !== []) : ?>
        <div class="alert alert-warning" role="alert">
            <strong><?php echo Text::_('COM_CENTRO_CONFLITO_DE_SALA'); ?></strong>
            <?php foreach ($this->conflitos as $outra) : ?>
                <?php echo $this->escape(Text::sprintf(
                    'COM_CENTRO_CONFLITO_AVISO',
                    implode(', ', array_filter([(string) $outra->sala, $outra->andar])),
                    (string) $outra->estado,
                    VisitasModel::periodoEmUmaLinha($outra),
                    $outra->natureza === 'evento'
                        ? (string) $outra->evento_nome : OrganizacoesDaVisita::juntar($outra->organizacao)
                )); ?>
            <?php endforeach; ?>
            <?php echo Text::_('COM_CENTRO_CONFLITO_PODE_SALVAR'); ?>
            <?php if ($this->pedeConfirmacao) : ?>
                <div class="mt-2">
                    <button type="button" class="btn btn-warning"
                        onclick="document.getElementById('jform_salvar_mesmo_assim').value = 1;
                            Joomla.submitbutton('visita.apply');">
                        <?php echo Text::_('COM_CENTRO_SALVAR_MESMO_ASSIM'); ?></button>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    <div class="card">
        <div class="card-body">
            <h3 class="h5"><?php echo Text::_('COM_CENTRO_SOLICITANTE'); ?></h3>
            <?php echo $campo('demandante') . $campo('unidade_id'); ?>
            <?php // Unidade "Outra" (RN-56) ou gravada antes da lista mudar (chamado 59): o nome fica à vista. ?>
            <?php $unidadeAnterior = (string) ($this->item->unidade_nome ?? ''); ?>
            <?php if ($unidadeAnterior !== '' && (int) ($this->item->unidade_id ?? 0) === 0) : ?>
                <?php $anterior = Text::sprintf('COM_CENTRO_VISITA_UNIDADE_ANTERIOR', $unidadeAnterior); ?>
                <p class="small text-muted"><?php echo $this->escape($anterior); ?></p>
            <?php endif; ?>
            <?php echo $campo('cargo_id') . $emDuasColunas($campo('email'), $campo('telefone')); ?>
            <hr>
            <?php echo $campo('natureza') . $campo('organizacoes') . $campo('organizacoes_texto')
                . $campo('evento_nome'); ?>
            <?php echo $campo('estado') . $emDuasColunas($campo('inicio_em'), $campo('fim_em')); ?>
            <?php echo $campo('sala_id') . $campo('tipo_solicitacao_id'); ?>
            <?php echo $campo('objetivo_id') . $veioDaSugestao($item->objetivo_texto ?? null); ?>
            <?php echo $campo('motivo_id'); ?>
            <div class="control-group">
                <div class="control-label">
                    <span class="form-label"><?php echo Text::_('COM_CENTRO_VISITA_ORIGEM'); ?></span>
                </div>
                <div class="controls"><p class="form-control-plaintext"><?php echo $this->escape($origem); ?></p></div>
            </div>
            <?php echo $campo('observacoes'); ?>
            <?php echo $this->loadTemplate('forms'); ?>
            <?php if (!empty($item->id)) : ?>
                <p class="small text-muted">
                    <?php echo Text::sprintf('COM_CENTRO_RECEBIDO_EM', $quando($item->criada_em)); ?>
                    <?php if ($item->aberta_em !== null) : ?>
                        <?php echo Text::sprintf('COM_CENTRO_ABERTO_EM', $quando($item->aberta_em)); ?>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>
    </div>
    <?php echo $campo('id') . $campo('salvar_mesmo_assim') . $campo('objetivo_texto'); ?>
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
