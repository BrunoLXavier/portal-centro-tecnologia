<?php

/**
 * Bloco Participe (6.7, RF-40): o texto do módulo, editável pela administração, os botões "Pedir visita", "Pedir
 * evento" e "Pedir manutenção" (laranja, sem login) e "Enviar pauta" (azul; sem login, o Joomla leva a Entrar e
 * volta ao formulário) e o e-mail do setor.
 * Os botões marcam o fim da ourela (7.4).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Noticia;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \stdClass $module */

$email = htmlspecialchars((string) ComponentHelper::getParams('com_centro')->get('email_setor', ''));
$ligacao = '<a href="mailto:' . $email . '">' . $email . '</a>';
$pedido = Route::_('index.php?option=com_centro&view=pedido');
// RF-40, RN-25: o evento tem página própria, ao lado da visita.
$evento = Route::_('index.php?option=com_centro&view=evento');
// RF-40, RN-57: a manutenção vem depois do evento (tela 7 do mockup da fase 2).
$manutencao = Route::_('index.php?option=com_centro&view=manutencao');
// RF-40, RN-85: o acesso vem depois da manutenção (tela 8 do mockup da fase 3).
$acesso = Route::_('index.php?option=com_centro&view=acesso');
// RN-105 (fase 5): o pedido administrativo vem depois do acesso.
$administrativo = Route::_('index.php?option=com_centro&view=administrativo');
// RN-100: corrigir visitantes de um pedido já feito (tela 6 do mockup da fase 4).
$corrigir = Route::_('index.php?option=com_centro&view=visitantes');
$pauta = Noticia::linkDeEnviarPauta();
?>
<section class="bloco-participe">
    <h2><?php echo Text::_('TPL_CENTRO_PARTICIPE_TITULO'); ?></h2>
    <div class="card card-body mb-2"><?php echo $module->content; ?></div>
    <div class="participe__botoes" data-ourela-fim>
        <a class="btn btn-laranja" href="<?php echo $pedido; ?>"><?php echo Text::_('TPL_CENTRO_PEDIR_VISITA'); ?></a>
        <a class="btn btn-laranja" href="<?php echo $evento; ?>"><?php echo Text::_('TPL_CENTRO_PEDIR_EVENTO'); ?></a>
        <a class="btn btn-laranja" href="<?php echo $manutencao; ?>">
            <?php echo Text::_('TPL_CENTRO_PEDIR_MANUTENCAO'); ?></a>
        <a class="btn btn-laranja" href="<?php echo $acesso; ?>"><?php echo Text::_('TPL_CENTRO_PEDIR_ACESSO'); ?></a>
        <a class="btn btn-laranja" href="<?php echo $administrativo; ?>">
            <?php echo Text::_('TPL_CENTRO_PEDIDO_ADMINISTRATIVO'); ?></a>
        <a class="btn btn-outline-primary" href="<?php echo $corrigir; ?>">
            <?php echo Text::_('TPL_CENTRO_CORRIGIR_VISITANTES'); ?></a>
        <a class="btn btn-primary" href="<?php echo $pauta; ?>"><?php echo Text::_('TPL_CENTRO_PAUTA_ENVIAR'); ?></a>
    </div>
    <?php if ($email !== '') : ?>
        <p class="small mt-2"><?php echo Text::sprintf('TPL_CENTRO_PARTICIPE_EMAIL', $ligacao); ?></p>
    <?php endif; ?>
</section>
