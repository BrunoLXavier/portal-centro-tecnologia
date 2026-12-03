<?php

/** Tela 15: o chamado para o autor, com captura, marcações, histórico e conversa; comentar não muda o estado. */

declare(strict_types=1);

use Blx\Component\Achados\Administrator\Dominio\EstadoAchado;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Blx\Component\Achados\Site\View\Achado\HtmlView $this */

$achado = $this->chamado->achado;
$id = (int) $achado->id;
$layouts = JPATH_ADMINISTRATOR . '/components/com_achados/layouts';
$imagem = Route::_('index.php?option=com_achados&task=captura.exibir&id=' . $id, false);
$estado = AchadosComponent::instancia()->listas()->nomeDoEstado(EstadoAchado::from((string) $achado->estado));
$quando = HTMLHelper::_('date', (string) $achado->criado_em, Text::_('COM_ACHADOS_FORMATO_DATA'));
?>
<div class="achados-achado">
    <span class="badge text-bg-light"><?php echo $this->escape($estado); ?></span>
    <h1><?php echo $this->escape((string) ($achado->titulo_tela ?: $achado->endereco)); ?></h1>
    <p class="small"><?php echo $this->escape(Text::sprintf('COM_ACHADOS_REGISTRADO_EM_X', $quando)); ?></p>
    <?php echo LayoutHelper::render('achados.captura', ['chamado' => $this->chamado, 'imagem' => $imagem], $layouts); ?>
    <?php echo LayoutHelper::render('achados.conversa', ['chamado' => $this->chamado], $layouts); ?>
    <form action="<?php echo Route::_('index.php?option=com_achados&id=' . $id); ?>" method="post">
        <label class="form-label" for="achados-comentario">
            <?php echo Text::_('COM_ACHADOS_ESCREVA_COMENTARIO'); ?></label>
        <textarea class="form-control" id="achados-comentario" name="comentario" rows="3" required></textarea>
        <button type="submit" class="btn btn-primary mt-2" name="task" value="achado.comentar">
            <?php echo Text::_('COM_ACHADOS_COMENTAR'); ?></button>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
