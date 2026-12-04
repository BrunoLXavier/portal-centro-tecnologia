<?php

/** Conversa e histórico de um chamado, iguais no painel (tela 17) e no site (tela 15). O histórico só cresce. */

declare(strict_types=1);

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var array{chamado: object} $displayData */

$chamado = $displayData['chamado'];
$listas = AchadosComponent::instancia()->listas();
$quando = static fn (string $utc): string => HTMLHelper::_('date', $utc, Text::_('COM_ACHADOS_FORMATO_DATA'));
$texto = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
?>
<h2 class="achados-titulo"><?php echo Text::_('COM_ACHADOS_HISTORICO'); ?></h2>
<ul class="achados-historico list-unstyled">
    <?php foreach ($chamado->historico as $mudanca) : ?>
        <li><?php echo $texto(Text::sprintf(
            'COM_ACHADOS_HISTORICO_LINHA',
            $quando((string) $mudanca->quando),
            $listas->nomeDoEstado(EstadoAchado::from((string) $mudanca->para)),
            (string) $mudanca->autor_nome
        )); ?>
            <?php if ((string) $mudanca->comentario !== '') : ?>
                <div class="small"><?php echo $texto((string) $mudanca->comentario); ?></div>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
<h2 class="achados-titulo"><?php echo Text::_('COM_ACHADOS_CONVERSA'); ?></h2>
<?php if ($chamado->comentarios === []) : ?>
    <p class="small"><?php echo Text::_('COM_ACHADOS_CONVERSA_VAZIA'); ?></p>
<?php endif; ?>
<?php foreach ($chamado->comentarios as $comentario) : ?>
    <div class="card card-body mb-2 achados-comentario">
        <?php $assinatura = (string) $comentario->autor_nome . ', ' . $quando((string) $comentario->quando); ?>
        <div class="small"><?php echo $texto($assinatura); ?></div>
        <div><?php echo nl2br($texto((string) $comentario->texto)); ?></div>
    </div>
<?php endforeach; ?>
