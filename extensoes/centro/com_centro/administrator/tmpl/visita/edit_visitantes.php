<?php

/**
 * RN-182: os visitantes do pedido, só para leitura, agrupados pela organização, com os sem organização no fim. A
 * correção continua com quem pediu (RN-100); o CPF fica na lista da recepção.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Visitantes\PorOrganizacao;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visita\HtmlView $this */

$ouTraco = fn (string $texto): string => $texto === '' ? '—' : $this->escape($texto);
?>
<table class="table centro-visitantes">
    <thead>
        <tr>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_VISITANTE'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_CARGO'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITANTES_TELEFONE'); ?></th>
        </tr>
    </thead>
    <?php foreach (PorOrganizacao::agrupar($this->visitantes) as [$organizacao, $doGrupo]) : ?>
        <tbody>
            <tr class="centro-visitantes__grupo">
                <th scope="colgroup" colspan="3"><?php echo $organizacao === ''
                    ? Text::_('COM_CENTRO_VISITANTES_SEM_ORGANIZACAO') : $this->escape($organizacao); ?></th>
            </tr>
            <?php foreach ($doGrupo as $visitante) : ?>
                <tr>
                    <th scope="row"><span data-captura="ocultar"><?php echo $this->escape($visitante->nome); ?></span>
                        <div class="small text-muted fw-normal" data-captura="ocultar">
                            <?php echo $ouTraco($visitante->email); ?></div></th>
                    <td><?php echo $ouTraco($visitante->cargo); ?></td>
                    <td data-captura="ocultar"><?php echo $ouTraco($visitante->telefone); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    <?php endforeach; ?>
</table>
