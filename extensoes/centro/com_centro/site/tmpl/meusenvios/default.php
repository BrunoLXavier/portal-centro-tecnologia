<?php

/**
 * Tela 8, Minhas visitas (RF-50, achado 82): visitas pedidas logado, com estado e motivo, busca por texto e
 * "Ver mais" (RF-53). As notícias enviadas ficam na outra página, Minhas notícias (noticias.php).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Site\Helper\DocumentosDoPedido;
use Firjan\Component\Centro\Site\Helper\FerramentasDaLista;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\Lembretes;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Meusenvios\HtmlView $this */

$exigeMotivo = ['recusada', 'cancelada'];
$lista = $this->lista;
// O fim do pedido é relógio de parede do prédio; o agora também (seção 15 do AGENTS.md).
$agora = new \DateTimeImmutable(
    (new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s')
);
$deEventos = $this->getLayout() === 'eventos';
?>
<div class="centro-meus-envios">
    <h1 id="visitas"><?php echo Text::_($this->titulo); ?></h1>
    <?php // RN-54: "Contar como foi" dos pedidos realizados, acima da lista (tela 8 do mockup dos formulários). ?>
    <?php foreach ($this->lembretes as $lembrete) : ?>
        <?php echo Lembretes::cartao($lembrete); ?>
    <?php endforeach; ?>
    <?php echo FerramentasDaLista::busca(
        $lista,
        'COM_CENTRO_BUSCA_VISITAS',
        Route::_('index.php?option=com_centro&view=meusenvios')
    ); ?>
    <?php if ($this->visitas === []) : ?>
        <p><?php echo FerramentasDaLista::vazio($lista, $this->vazio); ?></p>
    <?php endif; ?>
    <?php foreach ($this->visitas as $visita) : ?>
        <?php $lugar = implode(', ', array_filter([(string) $visita->sala, (string) $visita->andar])); ?>
        <div class="card card-body mb-2">
            <span class="badge text-bg-light align-self-start">
                <?php echo Text::_('COM_CENTRO_ESTADO_' . strtoupper((string) $visita->estado)); ?></span>
            <?php $organizacoes = $visita->natureza === 'evento'
                ? (string) $visita->evento_nome : OrganizacoesDaVisita::juntar($visita->organizacao); ?>
            <div class="fw-medium mt-1"><?php echo $this->escape($organizacoes); ?></div>
            <?php $inicio = new \DateTimeImmutable((string) $visita->inicio_em); ?>
            <?php $periodo = Formato::periodo($inicio, new \DateTimeImmutable((string) $visita->fim_em)); ?>
            <div class="small"><?php echo $this->escape(implode(', ', array_filter([$periodo, $lugar]))); ?></div>
            <?php if (in_array($visita->estado, $exigeMotivo, true) && $visita->motivo !== null) : ?>
                <?php $motivo = Text::sprintf('COM_CENTRO_MEUS_ENVIOS_MOTIVO', (string) $visita->motivo); ?>
                <div class="small"><?php echo $this->escape($motivo); ?></div>
            <?php endif; ?>
            <?php // RN-100: até o fim do pedido, quem pediu corrige os visitantes sem código. ?>
            <?php $aberto = new \DateTimeImmutable((string) $visita->fim_em) > $agora; ?>
            <?php if ((int) $visita->visitantes > 0 || $aberto) : ?>
                <?php $corrigir = Route::_('index.php?option=com_centro&view=visitantes&numero=' . $visita->id); ?>
                <div class="small">
                    <?php echo Text::plural('COM_CENTRO_MEUS_ENVIOS_VISITANTES', (int) $visita->visitantes); ?>
                    <?php if ($aberto) : ?>
                        · <a href="<?php echo $corrigir; ?>"><?php echo Text::_('COM_CENTRO_CORRIGIR_TITULO'); ?></a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($visita->natureza === 'evento') : ?>
                <?php echo DocumentosDoPedido::bloco('evento', (int) $visita->id); ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php echo FerramentasDaLista::verMais($lista); ?>
    <a class="btn btn-laranja w-100 mt-2"
        href="<?php echo Route::_('index.php?option=com_centro&view=' . ($deEventos ? 'evento' : 'pedido')); ?>">
        <?php echo Text::_($deEventos ? 'COM_CENTRO_EVENTO_TITULO' : 'COM_CENTRO_PEDIR_VISITA'); ?></a>
</div>
