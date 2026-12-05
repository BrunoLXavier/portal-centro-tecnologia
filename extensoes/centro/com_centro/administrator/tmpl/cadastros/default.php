<?php

/** RF-72: Cadastros, com um atalho para cada tela que a pessoa abre. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\AbasDosCadastros;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Cadastros\HtmlView $this */
?>
<p><?php echo Text::_('COM_CENTRO_CADASTROS_EXPLICACAO'); ?></p>
<div class="row row-cols-1 row-cols-md-3 g-3">
    <?php foreach ($this->telas as $tela) : ?>
        <?php [$nome, $descricao] = AbasDosCadastros::TELAS[$tela]; ?>
        <div class="col">
            <a class="card h-100 text-decoration-none"
                href="<?php echo Route::_('index.php?option=com_centro&view=' . $tela); ?>">
                <span class="card-body">
                    <span class="h4 card-title d-block"><?php echo Text::_($nome); ?></span>
                    <span class="card-text d-block text-body"><?php echo Text::_($descricao); ?></span>
                </span>
            </a>
        </div>
    <?php endforeach; ?>
</div>
