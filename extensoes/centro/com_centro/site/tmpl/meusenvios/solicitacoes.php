<?php

/**
 * Minhas manutenções e Meus acessos (RN-63, RN-96): os pedidos de manutenção ou de acesso
 * da própria conta, do mais novo ao mais antigo, com número, estado e, quando não atendido, o motivo. A view
 * entrega só uma das listas, conforme o item de Minha área.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Acesso\AcessoResumido;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\ConsultarMinhasSolicitacoes;
use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\Solicitacao;
use Firjan\Component\Centro\Site\Helper\DocumentosDoPedido;
use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Meusenvios\HtmlView $this */

$texto = static fn (string $prefixo, string $valor): string => Text::_($prefixo . strtoupper($valor));
// Os dois estados de fim têm nomes diferentes, mas o mesmo selo (RN-60, RN-91).
$selo = static fn (string $estado): string => match ($estado) {
    'em_andamento' => 'text-bg-warning',
    'concluido', 'liberado' => 'text-bg-success',
    'nao_atendido' => 'text-bg-danger',
    default => 'text-bg-light',
};
$cartoes = [];
foreach ($this->solicitacoes as $pedido) {
    $cartoes[] = [$pedido->enviadoEm, $pedido];
}
foreach ($this->acessos as $pedido) {
    $cartoes[] = [$pedido->criadoEm, $pedido];
}
$pedir = $this->getLayout() === 'acessos' ? 'acesso' : 'manutencao';
$textoDoPedir = $pedir === 'acesso' ? 'COM_CENTRO_MEUS_ACESSOS_PEDIR' : 'COM_CENTRO_MINHAS_SOLICITACOES_PEDIR';
usort($cartoes, static fn (array $a, array $b): int => strcmp($b[0], $a[0]));
?>
<div class="centro-meus-envios">
    <h1><?php echo Text::_($this->titulo); ?></h1>
    <?php if ($cartoes === []) : ?>
        <p><?php echo Text::_('COM_CENTRO_MINHAS_SOLICITACOES_NENHUMA'); ?>
            <a href="<?php echo Route::_('index.php?option=com_centro&view=' . $pedir); ?>">
                <?php echo Text::_($textoDoPedir); ?></a></p>
    <?php endif; ?>
    <?php foreach ($cartoes as [$quando, $pedido]) : ?>
        <?php if ($pedido instanceof Solicitacao) : ?>
            <?php $titulo = Text::sprintf('COM_CENTRO_MINHAS_SOLICITACOES_MANUTENCAO', $pedido->numero) . ' · '
                . $this->escape(ConsultarMinhasSolicitacoes::resumo($pedido->descricao));
            $detalhe = implode(' · ', [
                $texto('COM_CENTRO_SITE_MANUTENCAO_TIPO_', $pedido->tipo->value),
                $texto('COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE_', $pedido->prioridade->value),
                Formato::dataLonga($quando),
            ]);
            $estado = $texto('COM_CENTRO_SITE_MANUTENCAO_ESTADO_', $pedido->estado->value); ?>
        <?php else : ?>
            <?php /** @var AcessoResumido $pedido */
            $titulo = Text::sprintf('COM_CENTRO_MINHAS_SOLICITACOES_ACESSO', $pedido->numero) . ' · '
                . $this->escape($pedido->quemRecebe);
            $detalhe = $this->escape(implode(', ', $pedido->pedidos)) . ' · ' . Formato::dataLonga($quando);
            $estado = $texto('COM_CENTRO_SITE_ACESSO_ESTADO_', $pedido->estado->value); ?>
        <?php endif; ?>
        <div class="card card-body mb-2">
            <div class="fw-medium"><?php echo $titulo; ?></div>
            <div class="small"><?php echo $detalhe; ?></div>
            <span class="badge <?php echo $selo($pedido->estado->value); ?> align-self-start mt-1">
                <?php echo $estado; ?></span>
            <?php if ($pedido->motivo !== null) : ?>
                <div class="small mt-1">
                    <?php $motivo = Text::sprintf('COM_CENTRO_MINHAS_SOLICITACOES_MOTIVO', $pedido->motivo); ?>
                    <?php echo $this->escape($motivo); ?>
                </div>
            <?php endif; ?>
            <?php if ($pedido instanceof AcessoResumido) : ?>
                <?php echo DocumentosDoPedido::bloco('acesso', $pedido->numero); ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
