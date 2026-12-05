<?php

/**
 * Cartões das unidades com as coordenações e os gestores (RN-141), iguais no bloco Contatos da página inicial
 * (RN-142) e na página Contatos (RN-143): cada unidade com as coordenações, cada uma com os seus gestores, e no fim
 * os gestores sem coordenação.
 */

declare(strict_types=1);

\defined('_JEXEC') or die;

/** @var array{unidades: list<\Firjan\Component\Centro\Administrator\Aplicacao\Predio\UnidadeNaTela>} $displayData */
?>
<?php foreach ($displayData['unidades'] as $naTela) : ?>
    <?php $unidade = $naTela->unidade; ?>
    <div class="card card-body mb-2">
        <div class="fw-medium"><?php echo htmlspecialchars($unidade->nome); ?></div>
        <?php // Sem o tipo, que repetia o nome (chamado 54). ?>
        <?php if ($unidade->competencias !== '') : ?>
            <div class="small"><?php echo htmlspecialchars($unidade->competencias); ?></div>
        <?php endif; ?>
        <?php foreach ($naTela->coordenacoes as $coordenacao) : ?>
            <div class="predio__coordenacao">
                <div class="predio__coordenacao-nome"><?php echo htmlspecialchars($coordenacao['nome']); ?></div>
                <?php foreach ($coordenacao['gestores'] as $coordenador) : ?>
                    <?php require __DIR__ . '/contatos_gestor.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <?php foreach ($naTela->coordenadores as $coordenador) : ?>
            <?php require __DIR__ . '/contatos_gestor.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
