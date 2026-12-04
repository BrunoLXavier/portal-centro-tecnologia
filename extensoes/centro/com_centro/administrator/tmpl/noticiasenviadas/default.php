<?php

/** Tela 31: notícias enviadas pelo site, com quem enviou e se tinha conta (RN-30, RN-37). */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Model\NoticiaenviadaModel;
use Firjan\Component\Centro\Administrator\Model\NoticiasenviadasModel;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Noticiasenviadas\HtmlView $this */

$abrir = 'index.php?option=com_centro&view=noticiaenviada&id=';
$aba = 'index.php?option=com_centro&view=noticiasenviadas&situacao=';
?>
<ul class="nav nav-tabs mb-3">
    <?php foreach (NoticiasenviadasModel::SITUACOES as $situacao) : ?>
        <?php $atual = $situacao === $this->situacao; ?>
        <li class="nav-item">
            <a class="nav-link<?php echo $atual ? ' active" aria-current="page' : ''; ?>"
                href="<?php echo Route::_($aba . $situacao); ?>">
                <?php echo Text::_('COM_CENTRO_NOTICIAS_' . strtoupper($situacao)); ?></a>
        </li>
    <?php endforeach; ?>
</ul>
<?php if ($this->itens === []) : ?>
    <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_NOTICIAS_ENVIADAS_VAZIA'); ?></div>
<?php else : ?>
    <table class="table">
        <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_NOTICIAS_ENVIADAS'); ?></caption>
        <thead>
            <tr>
                <th scope="col"><?php echo Text::_('COM_CENTRO_NOTICIA_TITULO_COLUNA'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_NOTICIA_ENVIADA_POR'); ?></th>
                <th scope="col"><?php echo Text::_('COM_CENTRO_NOTICIA_CATEGORIA_SUGERIDA'); ?></th>
                <th scope="col" class="w-5"><?php echo Text::_('COM_CENTRO_NOTICIA_COM_FOTO'); ?></th>
                <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_NOTICIA_RECEBIDA_EM'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($this->itens as $item) : ?>
                <tr>
                    <th scope="row">
                        <a href="<?php echo Route::_($abrir . (int) $item->id); ?>">
                            <?php echo $this->escape($item->titulo); ?></a>
                    </th>
                    <td>
                        <?php echo $this->escape($item->nome); ?>
                        <div class="small text-muted"><?php echo $this->escape($item->email); ?>,
                            <?php echo Text::_((int) $item->conta_id > 0
                                ? 'COM_CENTRO_NOTICIA_COM_CONTA' : 'COM_CENTRO_NOTICIA_SEM_CONTA'); ?></div>
                    </td>
                    <td><?php echo $this->escape((string) $item->categoria); ?></td>
                    <td><?php echo Text::_($item->foto !== '' ? 'JYES' : 'JNO'); ?></td>
                    <td><?php echo NoticiaenviadaModel::quando((string) $item->criada_em); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>
