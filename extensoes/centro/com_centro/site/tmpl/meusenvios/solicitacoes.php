<?php

/**
 * Minhas solicitações (RN-63, tela 6 do mockup da fase 2): os pedidos de manutenção da própria conta, com número,
 * o começo da descrição, tipo, prioridade, envio, estado e, quando não atendido, o motivo. As fases 3 e 5 vão
 * listar aqui os pedidos delas.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\ConsultarMinhasSolicitacoes;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\EstadoManutencao;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Meusenvios\HtmlView $this */

$texto = static fn (string $prefixo, string $valor): string => Text::_($prefixo . strtoupper($valor));
$selo = [
    EstadoManutencao::Recebido->value => 'text-bg-light',
    EstadoManutencao::EmAndamento->value => 'text-bg-warning',
    EstadoManutencao::Concluido->value => 'text-bg-success',
    EstadoManutencao::NaoAtendido->value => 'text-bg-danger',
];
?>
<div class="centro-meus-envios">
    <h1><?php echo Text::_('COM_CENTRO_MINHAS_SOLICITACOES_TITULO'); ?></h1>
    <?php if ($this->solicitacoes === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_MINHAS_SOLICITACOES_NENHUMA'); ?>
            <a href="<?php echo Route::_('index.php?option=com_centro&view=manutencao'); ?>">
                <?php echo Text::_('COM_CENTRO_MINHAS_SOLICITACOES_PEDIR'); ?></a></p>
    <?php endif; ?>
    <?php foreach ($this->solicitacoes as $pedido) : ?>
        <div class="card card-body mb-2">
            <div class="fw-medium">
                <?php echo Text::sprintf('COM_CENTRO_MINHAS_SOLICITACOES_NUMERO', $pedido->numero); ?> ·
                <?php echo $this->escape(ConsultarMinhasSolicitacoes::resumo($pedido->descricao)); ?></div>
            <div class="small"><?php echo implode(' · ', [
                $texto('COM_CENTRO_SITE_MANUTENCAO_TIPO_', $pedido->tipo->value),
                $texto('COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE_', $pedido->prioridade->value),
                Formato::dataLonga($pedido->enviadoEm),
            ]); ?></div>
            <span class="badge <?php echo $selo[$pedido->estado->value]; ?> align-self-start mt-1">
                <?php echo $texto('COM_CENTRO_SITE_MANUTENCAO_ESTADO_', $pedido->estado->value); ?></span>
            <?php if ($pedido->motivo !== null) : ?>
                <div class="small mt-1">
                    <?php $motivo = Text::sprintf('COM_CENTRO_MINHAS_SOLICITACOES_MOTIVO', $pedido->motivo); ?>
                    <?php echo $this->escape($motivo); ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
