<?php

/**
 * Bloco "Quem está no prédio" (6.5, RN-42, RN-43, chamados 33 e 56): cada unidade publicada com os
 * coordenadores. Nome, e-mail, celular e WhatsApp para todos; o ramal só para quem entrou. As unidades e os
 * coordenadores vêm do painel do centro.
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
?>
<?php if ($unidades !== []) : ?>
    <section class="bloco-predio">
        <h2><?php echo Text::_('TPL_CENTRO_PREDIO_TITULO'); ?></h2>
        <?php foreach ($unidades as $naTela) : ?>
            <?php $unidade = $naTela->unidade; ?>
            <div class="card card-body mb-2">
                <div class="fw-medium"><?php echo htmlspecialchars($unidade->nome); ?></div>
                <?php // Sem o tipo, que repetia o nome (chamado 54). ?>
                <?php if ($unidade->competencias !== '') : ?>
                    <div class="small"><?php echo htmlspecialchars($unidade->competencias); ?></div>
                <?php endif; ?>
                <?php foreach ($naTela->coordenadores as $coordenador) : ?>
                    <div class="predio__coordenador">
                        <?php echo htmlspecialchars($coordenador->nome); ?><br>
                        <a href="mailto:<?php echo htmlspecialchars($coordenador->email); ?>">
                            <?php echo htmlspecialchars($coordenador->email); ?></a>
                        <?php if ($coordenador->celular !== '') : ?>
                            <?php $celular = Text::sprintf('TPL_CENTRO_PREDIO_CELULAR', $coordenador->celular); ?>
                            <div class="small"><?php echo htmlspecialchars($celular); ?></div>
                        <?php endif; ?>
                        <?php if ($coordenador->linkDoWhatsapp() !== '') : ?>
                            <?php $whatsapp = htmlspecialchars($coordenador->linkDoWhatsapp()); ?>
                            <a class="predio__whatsapp" href="<?php echo $whatsapp; ?>" target="_blank" rel="noopener">
                                <?php echo Text::_('TPL_CENTRO_PREDIO_WHATSAPP'); ?></a>
                        <?php endif; ?>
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
