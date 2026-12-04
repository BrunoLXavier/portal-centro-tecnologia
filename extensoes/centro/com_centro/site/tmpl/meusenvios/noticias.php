<?php

/**
 * Tela 8, Minhas notícias (RF-50, achado 82): notícias enviadas logado, com o estágio e o motivo de não
 * publicação (RN-32), busca por texto e "Ver mais" (RF-53).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\FerramentasDaLista;
use Firjan\Component\Centro\Site\Helper\Formato;
use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Meusenvios\HtmlView $this */

$lista = $this->lista;
?>
<div class="centro-meus-envios">
    <h1 id="noticias"><?php echo Text::_('COM_CENTRO_MINHAS_NOTICIAS_TITULO'); ?></h1>
    <?php echo FerramentasDaLista::busca(
        $lista,
        'COM_CENTRO_BUSCA_NOTICIAS',
        Route::_('index.php?option=com_centro&view=meusenvios&layout=noticias')
    ); ?>
    <?php if ($this->pautas === []) : ?>
        <p><?php echo FerramentasDaLista::vazio($lista, 'COM_CENTRO_MEUS_ENVIOS_NENHUMA_PAUTA'); ?></p>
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
    <?php echo FerramentasDaLista::verMais($lista); ?>
    <a class="btn btn-primary w-100 mt-2" href="<?php echo Noticia::linkDeEnviarPauta(); ?>">
        <?php echo Text::_('COM_CENTRO_ENVIAR_PAUTA'); ?></a>
</div>
