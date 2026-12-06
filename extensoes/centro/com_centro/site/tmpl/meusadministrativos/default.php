<?php

/**
 * "Meus pedidos administrativos" (tela 8 do mockup da fase 5): número, tipo, envio, estado e o texto do financeiro;
 * em "aguardando correção", o formulário "Enviar o que falta", com anexos e comentário (RN-110).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Administrativo\EnviarOQueFalta;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\EstadoAdministrativo;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\RegraDosAnexos;
use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Firjan\Component\Centro\Site\Helper\CartaoDeArquivo;
use Firjan\Component\Centro\Site\Helper\DocumentosDoPedido;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Meusadministrativos\HtmlView $this */

$selo = static fn (EstadoAdministrativo $estado): string => match ($estado) {
    EstadoAdministrativo::EmAndamento => 'text-bg-warning',
    EstadoAdministrativo::AguardandoCorrecao => 'text-bg-info',
    EstadoAdministrativo::Concluido => 'text-bg-success',
    EstadoAdministrativo::NaoAtendido => 'text-bg-danger',
    default => 'text-bg-light',
};
$acao = Route::_('index.php?option=com_centro&task=administrativo.corrigir');
CartaoDeArquivo::usar($this->getDocument());
$megabytesDoAnexo = intdiv(RegraDosAnexos::MAXIMO_DE_BYTES, RegraDosAnexos::MEGABYTE);
?>
<div class="centro-meus-envios">
    <h1><?php echo Text::_('COM_CENTRO_MEUS_ADM_TITULO'); ?></h1>
    <?php if ($this->pedidos === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_MINHAS_SOLICITACOES_NENHUMA'); ?>
            <a href="<?php echo Route::_('index.php?option=com_centro&view=administrativo'); ?>">
                <?php echo Text::_('COM_CENTRO_MEUS_ADM_PEDIR'); ?></a></p>
    <?php endif; ?>
    <?php foreach ($this->pedidos as $pedido) : ?>
        <?php $aguardando = $pedido->estado === EstadoAdministrativo::AguardandoCorrecao; ?>
        <div class="card card-body mb-2">
            <div class="fw-medium"><?php echo Text::sprintf('COM_CENTRO_SITE_ADM_NUMERO', $pedido->numero)
                . ' · ' . Text::_('COM_CENTRO_ADM_TIPO_' . strtoupper($pedido->tipo->value)); ?></div>
            <div class="small"><?php echo Formato::dataLonga($pedido->enviadoEm->format('Y-m-d H:i:s')); ?></div>
            <span class="badge <?php echo $selo($pedido->estado); ?> align-self-start mt-1">
                <?php echo Text::_('COM_CENTRO_MEUS_ADM_ESTADO_' . strtoupper($pedido->estado->value)); ?></span>
            <?php if ($pedido->texto !== null) : ?>
                <div class="small mt-1"><?php echo $this->escape(Text::sprintf(
                    $aguardando ? 'COM_CENTRO_MEUS_ADM_FALTA' : 'COM_CENTRO_MINHAS_SOLICITACOES_MOTIVO',
                    $pedido->texto
                )); ?></div>
            <?php endif; ?>
            <?php echo DocumentosDoPedido::bloco('administrativo', $pedido->numero); ?>
            <?php if ($aguardando) : ?>
                <?php $id = 'falta-' . $pedido->numero; ?>
                <details class="mt-2">
                    <summary><?php echo Text::_('COM_CENTRO_MEUS_ADM_ENVIAR_FALTA'); ?></summary>
                    <form action="<?php echo $acao; ?>" method="post" enctype="multipart/form-data" class="mt-2">
                        <input type="hidden" name="numero" value="<?php echo $pedido->numero; ?>">
                        <?php // RN-147: os documentos obrigatórios que o pedido ainda não tem. ?>
                        <?php if (($this->faltam[$pedido->numero] ?? []) !== []) : ?>
                            <p class="small mb-2"><?php echo Text::_('COM_CENTRO_MEUS_ADM_DOCUMENTOS_FALTAM'); ?></p>
                            <ul class="small"><li><?php
                                echo implode('</li><li>', $this->faltam[$pedido->numero]); ?></li></ul>
                        <?php endif; ?>
                        <?php
                        $arquivos = '<label class="form-label" for="' . $id . '-arquivos">'
                            . Text::_('COM_CENTRO_MEUS_ADM_ARQUIVOS') . '</label>'
                            . '<input class="form-control" type="file" multiple id="' . $id . '-arquivos" name="'
                            . EnviarOQueFalta::CAMPO . '[]"><div class="form-text">'
                            . Text::plural('COM_CENTRO_ADM_ANEXO_DICA', CampoDeAnexo::MAXIMO_PADRAO) . '</div>';
                        echo CartaoDeArquivo::envolver($arquivos, CampoDeAnexo::MAXIMO_PADRAO, $megabytesDoAnexo);
                        ?>
                        <label class="form-label mt-2" for="<?php echo $id; ?>-comentario">
                            <?php echo Text::_('COM_CENTRO_MEUS_ADM_COMENTARIO'); ?></label>
                        <textarea class="form-control" id="<?php echo $id; ?>-comentario" name="comentario"
                            rows="3" maxlength="2000"></textarea>
                        <button type="submit" class="btn btn-primary mt-2">
                            <?php echo Text::_('COM_CENTRO_MEUS_ADM_ENVIAR'); ?></button>
                        <?php echo HTMLHelper::_('form.token'); ?>
                    </form>
                </details>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
