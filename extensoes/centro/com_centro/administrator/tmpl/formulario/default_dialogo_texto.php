<?php

/**
 * Tela 3 do mockup dos textos (RN-122 a RN-124): os marcadores viram botões, a prévia usa valores de exemplo e
 * marcador desconhecido ou e-mail sem {link} desliga "Aplicar". Fica fora do formulário da tela, que não se aninha.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

$exemplos = [];
foreach ($this->configuracao->catalogo->textos as $texto) {
    foreach ($texto->marcadores as $marcador) {
        $exemplos[$marcador] = Text::_('COM_CENTRO_FORMULARIOS_EXEMPLO_' . strtoupper($marcador));
    }
}
?>
<dialog id="centro-texto" class="border rounded p-0" style="width:min(40rem,95vw)" aria-labelledby="centro-texto-titulo"
    data-exemplos="<?php echo $this->escape((string) json_encode($exemplos)); ?>">
    <form method="dialog" class="p-3">
        <h2 class="h5" id="centro-texto-titulo" data-titulo></h2>
        <div class="mb-3">
            <label class="form-label" for="centro-texto-valor"><?php
                echo Text::_('COM_CENTRO_FORMULARIOS_TEXTO'); ?></label>
            <textarea class="form-control" id="centro-texto-valor" rows="4" data-valor
                aria-describedby="centro-texto-erro"></textarea>
        </div>
        <div class="mb-3" data-com-marcadores>
            <span class="form-label d-block"><?php echo Text::_('COM_CENTRO_FORMULARIOS_MARCADORES'); ?></span>
            <span class="d-flex flex-wrap gap-2" data-marcadores></span>
        </div>
        <p class="small text-danger" id="centro-texto-erro" role="alert" data-erro hidden></p>
        <p class="small text-body-secondary" data-aviso hidden></p>
        <p class="small mb-1"><?php echo Text::_('COM_CENTRO_FORMULARIOS_PREVIA'); ?></p>
        <p class="border rounded p-2 bg-body-tertiary" style="white-space:pre-line" data-previa></p>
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
<dialog id="centro-bloco" class="border rounded p-0" style="width:min(40rem,95vw)"
    aria-labelledby="centro-bloco-titulo">
    <form method="dialog" class="p-3">
        <h2 class="h5" id="centro-bloco-titulo" data-titulo></h2>
        <div class="mb-3">
            <label class="form-label" for="centro-bloco-rotulo"><?php
                echo Text::_('COM_CENTRO_FORMULARIOS_TITULO_DO_BLOCO'); ?></label>
            <input type="text" class="form-control" id="centro-bloco-rotulo" maxlength="255" data-rotulo>
        </div>
        <div class="mb-3">
            <label class="form-label" for="centro-bloco-ajuda"><?php
                echo Text::_('COM_CENTRO_FORMULARIOS_TEXTO_INTRODUCAO'); ?></label>
            <textarea class="form-control" id="centro-bloco-ajuda" rows="3" maxlength="1000" data-ajuda></textarea>
            <div class="form-text" data-dica></div>
        </div>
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
    </form>
</dialog>
