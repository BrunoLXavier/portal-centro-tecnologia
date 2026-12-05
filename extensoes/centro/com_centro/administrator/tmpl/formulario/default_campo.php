<?php

/**
 * Uma linha da tela 2 (RN-114, RN-115): os campos ocultos guardam o que o diálogo editou, e o campo travado manda
 * "aparece" (e "obrigatório", se o é no padrão) por campo oculto, com o interruptor só para ver.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\TextosDoFormulario;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

$campo = $this->campo;
$catalogo = $campo->catalogo;
$chave = $this->bloco->chave . '.' . $catalogo->chave;
$nome = 'campos[' . $this->bloco->chave . '][' . $catalogo->chave . ']';
$id = 'campo-' . $this->bloco->chave . '-' . $catalogo->chave;
$deCima = $this->deCima($campo);
// Sem ajuste, manda o padrão: o teto do servidor abaixo do padrão não vira ajuste ao salvar.
$limites = $campo->mudado ? $campo->limites : $catalogo->padrao;
$interruptor = function (string $qual, bool $ligado, bool $fixo) use ($nome, $id): string {
    $rotulo = Text::_('COM_CENTRO_FORMULARIOS_' . strtoupper($qual));

    return '<div class="form-check form-switch mb-0">'
        . '<input type="hidden" name="' . $nome . '[' . $qual . ']" value="' . ($fixo ? '1' : '0') . '">'
        . '<input class="form-check-input" type="checkbox" role="switch" id="' . $id . '-' . $qual . '"'
        . ($fixo ? ' disabled' : ' name="' . $nome . '[' . $qual . ']" value="1"') . ($ligado ? ' checked' : '')
        . ' data-' . $qual . '><label class="visually-hidden" for="' . $id . '-' . $qual . '">' . $rotulo
        . '</label></div>';
};
$notas = array_filter([
    $campo->rotuloDigitado === null ? ''
        : Text::sprintf('COM_CENTRO_FORMULARIOS_PADRAO_NOME', Text::_($catalogo->rotulo)),
    $campo->mudado && $campo->limites != $catalogo->padrao ? Text::sprintf(
        'COM_CENTRO_FORMULARIOS_PADRAO',
        TextosDoFormulario::limite($catalogo, $catalogo->padrao)
    ) : '',
    TextosDoFormulario::desligadoEm($campo),
    $catalogo->trava === null ? '' : Text::sprintf('COM_CENTRO_FORMULARIOS_TRAVADO', Text::_($catalogo->trava)),
]);
?>
<tr class="<?php echo $campo->mudado ? 'table-warning' : ''; ?>" data-campo="<?php echo $this->escape($chave); ?>"
    data-dados="<?php echo $this->escape((string) json_encode(TextosDoFormulario::dados($campo, $this->teto))); ?>">
    <td>
        <?php if ($deCima) : ?>
            <?php echo $this->loadTemplate('alca'); ?>
            <input type="hidden" name="<?php echo $nome; ?>[ordem]" data-ordem
                value="<?php echo $this->ordemDoCampo; ?>">
        <?php endif; ?>
    </td>
    <th scope="row" class="fw-normal">
        <?php if (!$deCima) : ?>
            <span aria-hidden="true">↳</span>
            <span class="visually-hidden"><?php echo Text::_('COM_CENTRO_FORMULARIOS_DEPENDENTE'); ?></span>
        <?php endif; ?>
        <span data-nome><?php echo $this->escape(TextosDoFormulario::nome($campo)); ?></span>
        <?php foreach ($notas as $nota) : ?>
            <div class="small text-body-secondary"><?php echo $this->escape($nota); ?></div>
        <?php endforeach; ?>
        <?php if (isset($this->erros[$chave])) : ?>
            <div class="small text-danger"><?php echo $this->escape($this->erros[$chave]); ?></div>
        <?php endif; ?>
        <input type="hidden" name="<?php echo $nome; ?>[rotulo]" data-rotulo
            value="<?php echo $this->escape((string) $campo->rotuloDigitado); ?>">
        <input type="hidden" name="<?php echo $nome; ?>[ajuda]" data-ajuda
            value="<?php echo $this->escape((string) $campo->ajudaDigitada); ?>">
        <?php foreach ($catalogo->tipo->limitesQueTem() as $limite) : ?>
            <input type="hidden" name="<?php echo $nome; ?>[limites][<?php echo $limite; ?>]"
                data-limite="<?php echo $limite; ?>" value="<?php echo $limites->valores()[$limite] ?? ''; ?>">
        <?php endforeach; ?>
    </th>
    <td><?php echo $interruptor('aparece', $campo->aparece, $catalogo->travado()); ?></td>
    <td><?php echo $interruptor(
        'obrigatorio',
        $campo->obrigatorio,
        $catalogo->travado() && $catalogo->obrigatorio
    ); ?></td>
    <td data-resumo><?php echo $this->escape(TextosDoFormulario::limite($catalogo, $campo->limites)); ?></td>
    <td>
        <button type="button" class="btn btn-secondary btn-sm" data-editar>
            <?php echo Text::_('COM_CENTRO_FORMULARIOS_EDITAR'); ?>
            <span class="visually-hidden"><?php echo $this->escape(TextosDoFormulario::nome($campo)); ?></span>
        </button>
    </td>
</tr>
