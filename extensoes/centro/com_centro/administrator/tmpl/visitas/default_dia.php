<?php

/**
 * Um dia da lista de visitas (RN-166): uma linha por visita, o pedido novo em destaque e o conflito de sala como uma
 * marca que mostra com qual visita (o balão abre pelo mouse, pelo toque e pelo foco, no conflito.js).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Model\VisitasModel;
use Firjan\Component\Centro\Administrator\View\Visitas\HtmlView;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var HtmlView $this */

$juntar = static fn (?string ...$partes): string => implode(', ', array_filter($partes));
$sala = static fn (object $linha): string => $linha->sala === null
    ? Text::_('COM_CENTRO_SEM_PREFERENCIA') : $juntar($linha->sala, $linha->andar);
$editar = static fn (object $linha): string => Route::_('index.php?option=com_centro&task=visita.edit&id='
    . (int) $linha->id);
?>
<table class="table centro-dia__tabela">
    <thead>
        <tr>
            <td class="w-1"><span class="visually-hidden"><?php echo Text::_('COM_CENTRO_MARCAR_TODAS'); ?></span></td>
            <th scope="col"><?php echo Text::_('COM_CENTRO_HORARIO'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_NATUREZA'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_EVENTO_OU_EMPRESA'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_SALA'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_DEMANDANTE'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_ORIGEM'); ?></th>
            <th scope="col"><?php echo Text::_('COM_CENTRO_VISITA_ESTADO'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($this->dia as $i => $linha) :
            $novo = HtmlView::ehNovo($linha);
            $nome = HtmlView::titulo($linha);
            $balao = 'centro-conflito-' . (int) $linha->id;
            ?>
        <tr<?php echo $novo ? ' class="centro-linha--nova"' : ''; ?>>
            <td><?php echo $this->podeGerir
                ? HTMLHelper::_('grid.id', $i, $linha->id, false, 'cid', 'cb', $nome) : ''; ?></td>
            <td class="text-nowrap centro-num"><?php echo $this->escape(HtmlView::horario($linha)); ?></td>
            <td><?php echo Text::_('COM_CENTRO_NATUREZA_' . strtoupper($linha->natureza)); ?></td>
            <th scope="row" class="centro-dia__nome">
                <?php if ($this->podeGerir) : ?>
                    <a href="<?php echo $editar($linha); ?>"><?php echo $this->escape($nome); ?></a>
                <?php else : ?>
                    <?php echo $this->escape($nome); ?>
                <?php endif; ?>
                <?php if ($novo) : ?>
                    <span class="centro-marcador centro-marcador--novo"><?php echo Text::_('COM_CENTRO_NOVO'); ?></span>
                <?php endif; ?>
                <?php if ($linha->conflitos !== []) : ?>
                <span class="centro-conflito" data-conflito>
                    <button type="button" class="centro-conflito__marca" aria-expanded="false"
                        aria-controls="<?php echo $balao; ?>"><?php echo Text::_('COM_CENTRO_CONFLITO'); ?></button>
                    <span class="centro-conflito__balao" id="<?php echo $balao; ?>" hidden>
                        <strong><?php echo Text::_('COM_CENTRO_CONFLITO_TITULO'); ?></strong>
                        <?php foreach ($linha->conflitos as $outra) : ?>
                        <span class="centro-conflito__outra">
                            <?php echo $this->escape(Text::sprintf(
                                'COM_CENTRO_CONFLITO_COM',
                                HtmlView::titulo($outra),
                                $juntar(VisitasModel::periodoEmUmaLinha($outra), $sala($outra))
                            )); ?>
                            <?php if ($this->podeGerir) : ?>
                            <a href="<?php echo $editar($outra); ?>">
                                <?php echo Text::_('COM_CENTRO_CONFLITO_ABRIR'); ?></a>
                            <?php endif; ?>
                        </span>
                        <?php endforeach; ?>
                    </span>
                </span>
                <?php endif; ?>
            </th>
            <td><?php echo $this->escape($sala($linha)); ?></td>
            <td data-captura="ocultar"><?php echo $this->escape($juntar($linha->demandante, $linha->cargo)); ?></td>
            <td><?php echo Text::_('COM_CENTRO_ORIGEM_' . strtoupper($linha->origem)); ?></td>
            <td><span class="centro-marcador centro-marcador--<?php echo $this->escape((string) $linha->estado); ?>">
                <?php echo Text::_('COM_CENTRO_ESTADO_' . strtoupper($linha->estado)); ?></span></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
