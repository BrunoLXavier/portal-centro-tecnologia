<?php

/**
 * Bloco "Quem está no prédio" (6.5, RN-42, RN-43, chamado 33): cada unidade publicada com os coordenadores. Nome e
 * e-mail para todos; o ramal só para quem entrou. As unidades e os coordenadores vêm do painel do centro.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

$usuario = Factory::getApplication()->getIdentity();
$unidades = CentroComponent::instancia()->consultarQuemEstaNoPredio()->executar(
    $usuario !== null && !$usuario->guest
);
Factory::getApplication()->getLanguage()->load('com_centro', JPATH_ADMINISTRATOR . '/components/com_centro');
?>
<?php if ($unidades !== []) : ?>
    <section class="bloco-predio">
        <h2><?php echo Text::_('TPL_CENTRO_PREDIO_TITULO'); ?></h2>
        <?php foreach ($unidades as $naTela) : ?>
            <?php $unidade = $naTela->unidade; ?>
            <div class="card card-body mb-2">
                <div class="fw-medium"><?php echo htmlspecialchars($unidade->nome); ?></div>
                <div class="small"><?php echo htmlspecialchars(implode('. ', array_filter([
                    Text::_('COM_CENTRO_TIPO_' . strtoupper($unidade->tipo->value)),
                    $unidade->competencias,
                ]))); ?></div>
                <?php foreach ($naTela->coordenadores as $coordenador) : ?>
                    <div class="predio__coordenador">
                        <?php echo htmlspecialchars($coordenador->nome); ?><br>
                        <a href="mailto:<?php echo htmlspecialchars($coordenador->email); ?>">
                            <?php echo htmlspecialchars($coordenador->email); ?></a>
                        <?php if ($coordenador->ramal !== '') : ?>
                            <?php $ramal = Text::sprintf('TPL_CENTRO_PREDIO_RAMAL', $coordenador->ramal); ?>
                            <div class="small"><?php echo htmlspecialchars($ramal); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
