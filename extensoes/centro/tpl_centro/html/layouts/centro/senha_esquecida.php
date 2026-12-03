<?php

/** Tela 18: o site não envia e-mail, então a senha nova vem da administração (RN-51, especificação 6.8). */

declare(strict_types=1);

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$email = htmlspecialchars((string) ComponentHelper::getParams('com_centro')->get('email_setor', ''));
$entrar = Route::_('index.php?option=com_users&view=login');
$ligacao = '<a href="mailto:' . $email . '">' . $email . '</a>';
?>
<div class="centro-conta">
    <h1><?php echo Text::_('TPL_CENTRO_ESQUECI'); ?></h1>
    <p><?php echo Text::_('TPL_CENTRO_ESQUECI_INTRO'); ?></p>
    <h2><?php echo Text::_('TPL_CENTRO_ESQUECI_COMO'); ?></h2>
    <div class="card card-body mb-2">
        <?php echo $email === ''
            ? Text::_('TPL_CENTRO_ESQUECI_SEM_EMAIL')
            : Text::sprintf('TPL_CENTRO_ESQUECI_EMAIL', $ligacao); ?>
    </div>
    <div class="card card-body mb-2"><?php echo Text::_('TPL_CENTRO_ESQUECI_PROVISORIA'); ?></div>
    <a class="btn btn-outline-primary w-100 mt-2" href="<?php echo $entrar; ?>">
        <?php echo Text::_('TPL_CENTRO_VOLTAR_ENTRAR'); ?></a>
</div>
