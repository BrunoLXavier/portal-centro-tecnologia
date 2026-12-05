<?php

/**
 * Bloco Contatos, antes "Fale com as nossas equipes" (6.5, RN-142, RN-42, RN-43, RN-141, chamados 33 e 56): cada
 * unidade publicada com as coordenações, cada uma com os seus gestores, e no fim os gestores sem coordenação. Nome,
 * e-mail, celular e WhatsApp para todos; o ramal só para quem entrou. Unidades, coordenações e gestores vêm do painel
 * do centro.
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
    <section class="bloco-predio" id="contatos">
        <h2><?php echo Text::_('TPL_CENTRO_PREDIO_TITULO'); ?></h2>
        <p class="bloco-frase"><?php echo Text::_('TPL_CENTRO_PREDIO_FRASE'); ?></p>
        <?php foreach ($unidades as $naTela) : ?>
            <?php $unidade = $naTela->unidade; ?>
            <div class="card card-body mb-2">
                <div class="fw-medium"><?php echo htmlspecialchars($unidade->nome); ?></div>
                <?php // Sem o tipo, que repetia o nome (chamado 54). ?>
                <?php if ($unidade->competencias !== '') : ?>
                    <div class="small"><?php echo htmlspecialchars($unidade->competencias); ?></div>
                <?php endif; ?>
                <?php foreach ($naTela->coordenacoes as $coordenacao) : ?>
                    <div class="predio__coordenacao">
                        <div class="predio__coordenacao-nome">
                            <?php echo htmlspecialchars($coordenacao['nome']); ?></div>
                        <?php foreach ($coordenacao['gestores'] as $coordenador) : ?>
                            <?php require __DIR__ . '/predio_gestor.php'; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($naTela->coordenadores as $coordenador) : ?>
                    <?php require __DIR__ . '/predio_gestor.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
