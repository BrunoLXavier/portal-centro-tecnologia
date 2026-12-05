<?php

/**
 * Tela 3 do mockup da configuração (RN-114, RN-118): o mesmo diálogo para todo campo, com só os limites do tipo.
 * "Aplicar" copia para a linha; nada grava antes de Salvar. Fica fora do formulário da tela, que não se aninha.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

$limites = [
    'caracteres' => 'LIM_CARACTERES',
    'minimo' => 'LIM_MINIMO',
    'maximo' => 'LIM_MAXIMO',
    'arquivos' => 'LIM_ARQUIVOS',
    'megabytes' => 'LIM_MEGABYTES',
];
?>
<dialog id="centro-campo" class="border rounded p-0" style="width:min(40rem,95vw)" aria-labelledby="centro-campo-titulo"
    data-por-envio="<?php echo $this->teto->megabytesPorEnvio(); ?>">
    <form method="dialog" class="p-3">
        <h2 class="h5" id="centro-campo-titulo" data-titulo></h2>
        <div class="mb-3">
            <label class="form-label" for="centro-campo-rotulo">
                <?php echo Text::_('COM_CENTRO_FORMULARIOS_NOME'); ?></label>
            <input type="text" class="form-control" id="centro-campo-rotulo" maxlength="255" data-rotulo>
        </div>
        <div class="mb-3">
            <label class="form-label" for="centro-campo-ajuda">
                <?php echo Text::_('COM_CENTRO_FORMULARIOS_AJUDA'); ?></label>
            <textarea class="form-control" id="centro-campo-ajuda" rows="3" maxlength="1000" data-ajuda></textarea>
        </div>
        <div class="d-flex gap-4 mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="centro-campo-aparece" data-aparece>
                <label class="form-check-label" for="centro-campo-aparece">
                    <?php echo Text::_('COM_CENTRO_FORMULARIOS_APARECE'); ?></label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="centro-campo-obrigatorio"
                    data-obrigatorio>
                <label class="form-check-label" for="centro-campo-obrigatorio">
                    <?php echo Text::_('COM_CENTRO_FORMULARIOS_OBRIGATORIO'); ?></label>
            </div>
        </div>
        <?php foreach ($limites as $limite => $texto) : ?>
            <div class="mb-3" data-limite="<?php echo $limite; ?>" hidden>
                <label class="form-label" for="centro-campo-<?php echo $limite; ?>">
                    <?php echo Text::_('COM_CENTRO_FORMULARIOS_' . $texto); ?></label>
                <input type="number" class="form-control w-auto" id="centro-campo-<?php echo $limite; ?>" step="1"
                    aria-describedby="centro-campo-<?php echo $limite; ?>-dica">
                <div class="form-text" id="centro-campo-<?php echo $limite; ?>-dica" data-dica></div>
            </div>
        <?php endforeach; ?>
        <div class="alert py-2" role="status" data-conta hidden></div>
        <div class="d-flex justify-content-between gap-2">
            <button type="button" class="btn btn-outline-secondary" data-padrao>
                <?php echo Text::_('COM_CENTRO_FORMULARIOS_VOLTAR_PADRAO'); ?></button>
            <span class="d-flex gap-2">
                <button type="submit" class="btn btn-secondary" value="cancelar">
                    <?php echo Text::_('JCANCEL'); ?></button>
                <button type="button" class="btn btn-primary" data-aplicar>
                    <?php echo Text::_('COM_CENTRO_FORMULARIOS_APLICAR'); ?></button>
            </span>
        </div>
        <p class="small text-body-secondary mt-2 mb-0"><?php echo Text::_('COM_CENTRO_FORMULARIOS_NADA_ANTES'); ?></p>
    </form>
</dialog>
