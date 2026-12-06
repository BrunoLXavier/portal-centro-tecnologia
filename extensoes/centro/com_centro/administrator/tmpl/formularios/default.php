<?php

/** Tela 1 do mockup da configuração (RF-63): formulários e blocos comuns, com quem mudou por último e quando. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\OpcoesDaTela;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formularios\HtmlView $this */

$linha = function (array $formulario): string {
    $endereco = Route::_('index.php?option=com_centro&view=formulario&formulario=' . $formulario['chave']);
    $nota = $formulario['nota'] === '' ? ''
        : '<div class="small text-body-secondary">' . $this->escape($formulario['nota']) . '</div>';

    return '<tr><th scope="row"><a href="' . $endereco . '">' . $this->escape($formulario['titulo']) . '</a>' . $nota
        . '</th><td>' . $formulario['campos'] . '</td><td>' . $formulario['mudados'] . '</td><td>'
        . $this->escape($formulario['ultima']) . '</td></tr>';
};
?>
<table class="table">
    <caption class="visually-hidden"><?php echo Text::_('COM_CENTRO_FORMULARIOS'); ?></caption>
    <thead>
        <tr>
            <th scope="col"><?php echo Text::_('COM_CENTRO_FORMULARIOS_FORMULARIO'); ?></th>
            <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_FORMULARIOS_CAMPOS'); ?></th>
            <th scope="col" class="w-10"><?php echo Text::_('COM_CENTRO_FORMULARIOS_MUDADOS'); ?></th>
            <th scope="col" class="w-25"><?php echo Text::_('COM_CENTRO_FORMULARIOS_ULTIMA'); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($this->formularios as $formulario) : ?>
            <?php echo $linha($formulario); ?>
        <?php endforeach; ?>
    </tbody>
    <tbody>
        <tr><th scope="rowgroup" colspan="4"><?php echo Text::_('COM_CENTRO_FORMULARIOS_COMUNS'); ?></th></tr>
        <?php foreach ($this->comuns as $formulario) : ?>
            <?php echo $linha($formulario); ?>
        <?php endforeach; ?>
    </tbody>
</table>
<?php echo OpcoesDaTela::painel('formularios'); ?>
