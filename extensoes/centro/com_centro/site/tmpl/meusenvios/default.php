<?php

/**
 * Tela 8: meus envios (RF-50): visitas pedidas logado e notícias enviadas, com estado e motivo (RN-32). Cada parte
 * tem busca por texto e "Ver mais" (RF-53, mockup 2026-12-04-chamados-26-a-38).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Infra\Visitas\OrganizacoesDaVisita;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\ListaDaTela;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Meusenvios\HtmlView $this */

$exigeMotivo = ['recusada', 'cancelada'];
$busca = function (ListaDaTela $lista, string $dica): string {
    $ocultos = '';
    foreach ($lista->outrosParametros() as $chave => $valor) {
        $ocultos .= '<input type="hidden" name="' . $this->escape($chave) . '" value="' . $this->escape($valor) . '">';
    }
    $limpar = $lista->busca === '' ? '' : '<a class="busca__limpar" href="'
        . $this->escape(Route::_('index.php?option=com_centro&view=meusenvios')) . '#' . $lista->nome . '">'
        . Text::_('COM_CENTRO_BUSCA_LIMPAR') . '</a>';

    return '<form class="busca" method="get" action="#' . $lista->nome . '" role="search">' . $ocultos
        . '<input class="form-control" type="search" name="' . $lista->campoDaBusca() . '" value="'
        . $this->escape($lista->busca) . '" placeholder="' . Text::_($dica) . '" aria-label="' . Text::_($dica) . '">'
        . '<button class="btn btn-primary" type="submit">' . Text::_('COM_CENTRO_BUSCA_BOTAO') . '</button></form>'
        . $limpar;
};
$verMais = fn (ListaDaTela $lista): string => $lista->temMais
    ? '<a class="btn btn-outline-primary w-100 mb-3" href="' . $this->escape($lista->enderecoDeVerMais()) . '">'
        . Text::_('COM_CENTRO_VER_MAIS') . '</a>'
    : '';
$vazio = static fn (ListaDaTela $lista, string $semNada): string => $lista->busca === ''
    ? Text::_($semNada) : Text::_('COM_CENTRO_BUSCA_NADA');
?>
<div class="centro-meus-envios">
    <h1><?php echo Text::_('COM_CENTRO_MEUS_ENVIOS_TITULO'); ?></h1>
    <h2 id="visitas"><?php echo Text::_('COM_CENTRO_MEUS_ENVIOS_VISITAS'); ?></h2>
    <?php echo $busca($this->listas['visitas'], 'COM_CENTRO_BUSCA_VISITAS'); ?>
    <?php if ($this->visitas === []) : ?>
        <p><?php echo $vazio($this->listas['visitas'], 'COM_CENTRO_MEUS_ENVIOS_NENHUMA_VISITA'); ?></p>
    <?php endif; ?>
    <?php foreach ($this->visitas as $visita) : ?>
        <?php $lugar = implode(', ', array_filter([(string) $visita->sala, (string) $visita->andar])); ?>
        <div class="card card-body mb-2">
            <span class="badge text-bg-light align-self-start">
                <?php echo Text::_('COM_CENTRO_ESTADO_' . strtoupper((string) $visita->estado)); ?></span>
            <?php $organizacoes = OrganizacoesDaVisita::juntar($visita->organizacao); ?>
            <div class="fw-medium mt-1"><?php echo $this->escape($organizacoes); ?></div>
            <div class="small"><?php echo $this->escape(implode(', ', array_filter([
                Formato::dia((string) $visita->data),
                Formato::horario((string) $visita->inicio, (string) $visita->fim),
                $lugar,
            ]))); ?></div>
            <?php if (in_array($visita->estado, $exigeMotivo, true) && $visita->motivo !== null) : ?>
                <?php $motivo = Text::sprintf('COM_CENTRO_MEUS_ENVIOS_MOTIVO', (string) $visita->motivo); ?>
                <div class="small"><?php echo $this->escape($motivo); ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php echo $verMais($this->listas['visitas']); ?>
    <h2 id="noticias"><?php echo Text::_('COM_CENTRO_MEUS_ENVIOS_PAUTAS'); ?></h2>
    <?php echo $busca($this->listas['noticias'], 'COM_CENTRO_BUSCA_NOTICIAS'); ?>
    <?php if ($this->pautas === []) : ?>
        <p><?php echo $vazio($this->listas['noticias'], 'COM_CENTRO_MEUS_ENVIOS_NENHUMA_PAUTA'); ?></p>
    <?php endif; ?>
    <?php foreach ($this->pautas as $pauta) : ?>
        <?php $publicada = (int) $pauta->state === 1; ?>
        <div class="card card-body mb-2">
            <span class="badge text-bg-light align-self-start">
                <?php echo $this->escape((string) $pauta->estagio); ?></span>
            <div class="fw-medium mt-1"><?php echo $this->escape((string) $pauta->title); ?></div>
            <div class="small"><?php echo $this->escape(Text::sprintf(
                $publicada ? 'COM_CENTRO_MEUS_ENVIOS_PUBLICADA_EM' : 'COM_CENTRO_MEUS_ENVIOS_ENVIADA_EM',
                Formato::dataLonga((string) ($publicada ? $pauta->publish_up : $pauta->created))
            )); ?></div>
            <?php if (!$publicada && $pauta->motivo !== null) : ?>
                <?php $motivo = Text::sprintf('COM_CENTRO_MEUS_ENVIOS_MOTIVO', (string) $pauta->motivo); ?>
                <div class="small"><?php echo $this->escape($motivo); ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php echo $verMais($this->listas['noticias']); ?>
    <div class="d-flex gap-2 mt-2">
        <?php $pauta = Noticia::linkDeEnviarPauta(); ?>
        <a class="btn btn-primary flex-fill" href="<?php echo $pauta; ?>">
            <?php echo Text::_('COM_CENTRO_ENVIAR_PAUTA'); ?></a>
        <a class="btn btn-laranja flex-fill" href="<?php echo Route::_('index.php?option=com_centro&view=pedido'); ?>">
            <?php echo Text::_('COM_CENTRO_PEDIR_VISITA'); ?></a>
    </div>
</div>
