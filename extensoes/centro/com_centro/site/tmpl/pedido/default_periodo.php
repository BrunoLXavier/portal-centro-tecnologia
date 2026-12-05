<?php

/** Bloco "Quando" de visita e evento: início e fim em data e hora, que podem atravessar dias (RN-13). */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */
?>
<h2><?php echo $this->desenho->tituloDoBloco('quando', Text::_('COM_CENTRO_PEDIDO_QUANDO')); ?></h2>
<?php echo $this->desenho->introducaoDoBloco('quando'); ?><div class="row">
    <?php echo $this->desenho->campos('quando', [
        'inicio_em' => fn (): string => '<div class="col-sm-6">' . $this->tela->campo('inicio_em') . '</div>',
        'fim_em' => fn (): string => '<div class="col-sm-6">' . $this->tela->campo('fim_em') . '</div>',
    ]); ?>
</div>
<p class="form-text mt-0"><?php echo Text::_('COM_CENTRO_PEDIDO_PERIODO_DICA'); ?></p>
