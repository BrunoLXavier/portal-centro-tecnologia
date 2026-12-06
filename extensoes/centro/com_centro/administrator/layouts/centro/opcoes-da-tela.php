<?php

/**
 * O painel Opções de uma tela (RN-170): um painel lateral com os ajustes do assunto, em seções com título e sem
 * abas, que grava só as chaves dele (task=opcoesdatela.salvar).
 *
 * @var array{
 *     assunto: string, formulario: \Joomla\CMS\Form\Form, volta: string, erros: array<string, string>
 * } $displayData
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$assunto = $displayData['assunto'];
$formulario = $displayData['formulario'];
?>
<dialog id="centro-opcoes" class="centro-opcoes" aria-labelledby="centro-opcoes-titulo"
    data-erros="<?php echo htmlspecialchars((string) json_encode($displayData['erros']), ENT_QUOTES, 'UTF-8'); ?>">
    <form action="<?php echo Route::_('index.php?option=com_centro&task=opcoesdatela.salvar&assunto=' . $assunto); ?>"
        method="post" class="form-validate centro-opcoes__forma">
        <header class="centro-opcoes__topo">
            <h2 id="centro-opcoes-titulo" class="h4 mb-0">
                <?php echo Text::_('COM_CENTRO_OPCOES_DA_TELA_' . strtoupper($assunto)); ?></h2>
            <button type="button" class="btn-close" data-fechar
                aria-label="<?php echo Text::_('JCLOSE'); ?>"></button>
        </header>
        <div class="centro-opcoes__rolar">
            <?php foreach ($formulario->getFieldsets() as $secao) : ?>
                <section class="centro-opcoes__secao">
                    <h3 class="h5"><?php echo Text::_($secao->label); ?></h3>
                    <?php if (($secao->description ?? '') !== '') : ?>
                        <p class="form-text"><?php echo Text::_($secao->description); ?></p>
                    <?php endif; ?>
                    <?php echo $formulario->renderFieldset($secao->name); ?>
                </section>
            <?php endforeach; ?>
        </div>
        <footer class="centro-opcoes__rodape">
            <button type="submit" class="btn btn-primary validate"><?php echo Text::_('JAPPLY'); ?></button>
            <button type="button" class="btn btn-secondary" data-fechar><?php echo Text::_('JCANCEL'); ?></button>
        </footer>
        <input type="hidden" name="volta" value="<?php echo base64_encode($displayData['volta']); ?>">
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</dialog>
