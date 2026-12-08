<?php

/**
 * RN-167: a coluna parada da visita, visível em qualquer aba: estado, começa, termina, sala com o aviso de conflito,
 * motivo de recusa ou cancelamento, e de onde o pedido veio, quando chegou e quando foi aberto.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Model\VisitasModel;
use Firjan\Component\Centro\Administrator\View\Visitas\HtmlView as ListaDeVisitas;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visita\HtmlView $this */

$item = $this->item;
$campo = fn (string $nome): string => $this->form->renderField($nome) . $this->outros->nota($nome);
$quando = static fn (string $utc): string => HTMLHelper::_('date', $utc, Text::_('COM_CENTRO_FORMATO_DATA_HORA'));
$origem = match (true) {
    empty($item->id) => Text::_('COM_CENTRO_ORIGEM_ADMINISTRACAO_LONGA'),
    $item->origem === 'site' && $this->registradoPor === '' => Text::_('COM_CENTRO_ORIGEM_SITE_SEM_LOGIN'),
    $item->origem === 'site' => Text::sprintf('COM_CENTRO_ORIGEM_SITE_POR', $this->registradoPor),
    default => Text::sprintf('COM_CENTRO_ORIGEM_ADMINISTRACAO_POR', $this->registradoPor),
};
?>
<aside class="card centro-decisao" aria-labelledby="centro-decisao-titulo">
    <div class="card-body">
        <h2 id="centro-decisao-titulo" class="h5"><?php echo Text::_('COM_CENTRO_VISITA_ESTADO'); ?></h2>
        <?php echo $campo('estado') . $campo('inicio_em') . $campo('fim_em') . $campo('sala_id'); ?>
        <?php if ($this->conflitos !== []) : ?>
            <div class="centro-decisao__conflito" role="alert">
                <strong><?php echo Text::_('COM_CENTRO_CONFLITO_DE_SALA'); ?></strong>
                <?php foreach ($this->conflitos as $outra) : ?>
                    <?php echo $this->escape(Text::sprintf(
                        'COM_CENTRO_CONFLITO_AVISO',
                        implode(', ', array_filter([(string) $outra->sala, $outra->andar])),
                        (string) $outra->estado,
                        VisitasModel::periodoEmUmaLinha($outra),
                        ListaDeVisitas::titulo($outra)
                    )); ?>
                <?php endforeach; ?>
                <?php echo Text::_('COM_CENTRO_CONFLITO_PODE_SALVAR'); ?>
                <?php if ($this->pedeConfirmacao) : ?>
                    <button type="button" class="btn btn-warning btn-sm mt-2"
                        onclick="document.getElementById('jform_salvar_mesmo_assim').value = 1;
                            Joomla.submitbutton('visita.apply');">
                        <?php echo Text::_('COM_CENTRO_SALVAR_MESMO_ASSIM'); ?></button>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php echo $campo('motivo_id'); ?>
        <p class="centro-decisao__meta">
            <?php echo $this->escape($origem); ?>
            <?php if (!empty($item->id)) : ?>
                <br><?php echo Text::sprintf('COM_CENTRO_RECEBIDO_EM', $quando($item->criada_em)); ?>
                <?php if ($item->aberta_em !== null) : ?>
                    <br><?php echo Text::sprintf('COM_CENTRO_ABERTO_EM', $quando($item->aberta_em)); ?>
                <?php endif; ?>
            <?php endif; ?>
        </p>
    </div>
</aside>
