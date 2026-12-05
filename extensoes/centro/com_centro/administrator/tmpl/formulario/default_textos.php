<?php

/**
 * Telas 1 e 4 do mockup dos textos (RF-67, RN-121): os textos da página ou de um e-mail de aviso. O campo oculto
 * guarda o que o diálogo editou; vazio é o padrão. Nada vale no site antes de Salvar.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\PadraoDoTexto;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

$marcar = fn (string $texto): string => (string) preg_replace(
    '/\{[a-z][a-z0-9_]*\}/',
    '<code>$0</code>',
    nl2br($this->escape($texto))
);
?>
<table class="table align-middle mb-0">
    <thead>
        <tr>
            <th scope="col" class="w-20"><?php echo Text::_('COM_CENTRO_FORMULARIOS_TEXTO'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_FORMULARIOS_COMO_ESTA'); ?></th>
            <td class="w-1"></td>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($this->textosDaSecao as $texto) : ?>
            <?php
            $padrao = PadraoDoTexto::de($texto);
            $mudado = $this->textosMudados[$texto->chave]->texto ?? '';
            $dados = [
                'nome' => Text::_($texto->nome),
                'padrao' => $padrao,
                'marcadores' => $texto->marcadores,
                'link' => $texto->linkObrigatorio,
                'longo' => $texto->longo,
            ];
            ?>
            <tr class="<?php echo $mudado === '' ? '' : 'table-warning'; ?>"
                data-dados="<?php echo $this->escape((string) json_encode($dados)); ?>">
                <th scope="row" class="fw-normal" data-nome><?php echo $this->escape($dados['nome']); ?></th>
                <td>
                    <div data-como-esta><?php echo $marcar($mudado === '' ? $padrao : $mudado); ?></div>
                    <?php if ($padrao === '' && $mudado === '') : ?>
                        <div class="small text-body-secondary"><?php
                            echo Text::_('COM_CENTRO_FORMULARIOS_PADRAO_VAZIO'); ?></div>
                    <?php endif; ?>
                    <?php if (isset($this->erros['texto.' . $texto->chave])) : ?>
                        <div class="small text-danger"><?php
                            echo $this->escape($this->erros['texto.' . $texto->chave]); ?></div>
                    <?php endif; ?>
                    <input type="hidden" name="textos[<?php echo $texto->chave; ?>]" data-texto
                        value="<?php echo $this->escape($mudado); ?>">
                </td>
                <td>
                    <button type="button" class="btn btn-secondary btn-sm" data-editar-texto>
                        <?php echo Text::_('COM_CENTRO_FORMULARIOS_EDITAR'); ?>
                        <span class="visually-hidden"><?php echo $this->escape($dados['nome']); ?></span>
                    </button>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
