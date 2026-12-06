<?php

/**
 * A decisão das fichas de manutenção e de acesso (RN-60, RF-56, RN-168): o estado em botões de escolha, o texto para
 * quem pediu e o botão de gravar.
 *
 * @var array{
 *     acao: string, tarefa: string, estados: array<string, string>, atual: string, campo: string, motivo: string,
 *     rotulo: string, dica: string, limite: int
 * } $displayData
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

?>
<form action="<?php echo $displayData['acao']; ?>" method="post">
    <fieldset>
        <legend class="h5"><?php echo Text::_('COM_CENTRO_MANUTENCAO_ESTADO'); ?></legend>
        <div class="centro-estado-escolha">
            <?php foreach ($displayData['estados'] as $valor => $rotulo) : ?>
                <label class="form-check">
                    <input class="form-check-input" type="radio" name="estado" value="<?php echo $valor; ?>"
                        <?php echo $valor === $displayData['atual'] ? 'checked' : ''; ?> required>
                    <?php echo $rotulo; ?>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <?php $campo = $displayData['campo']; ?>
    <label class="form-label mt-3" for="<?php echo $campo; ?>"><?php echo Text::_($displayData['rotulo']); ?></label>
    <textarea class="form-control" id="<?php echo $campo; ?>" name="<?php echo $campo; ?>" rows="3"
        maxlength="<?php echo $displayData['limite']; ?>" aria-describedby="<?php echo $campo; ?>-dica"><?php
            echo htmlspecialchars($displayData['motivo'], ENT_QUOTES, 'UTF-8'); ?></textarea>
    <div class="form-text" id="<?php echo $campo; ?>-dica"><?php echo Text::_($displayData['dica']); ?></div>
    <button type="submit" class="btn btn-primary mt-3" name="task" value="<?php echo $displayData['tarefa']; ?>">
        <?php echo Text::_('COM_CENTRO_MANUTENCAO_GRAVAR_ESTADO'); ?></button>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
