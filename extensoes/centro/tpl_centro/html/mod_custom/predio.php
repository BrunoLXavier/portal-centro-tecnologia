<?php

/**
 * Bloco Contatos, antes "Fale com as nossas equipes" (6.5, RN-142, RN-42, RN-43, RN-141, chamados 33 e 56): só os
 * gestores que a administração marcou em destaque (RN-143), nos cartões da página Contatos, e o botão "Todos os
 * contatos", no estilo dos botões dos outros blocos (chamado 112). Sem nenhum em destaque, ficam a frase e o botão.
 * O ramal só aparece para quem entrou.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Predio\FiltroDeContatos;
use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$usuario = Factory::getApplication()->getIdentity();
$unidades = CentroComponent::instancia()->predio()->consultarContatos()->executar(
    $usuario !== null && !$usuario->guest,
    FiltroDeContatos::soDestaque()
);
?>
<section class="bloco-predio" id="contatos">
    <h2><?php echo Text::_('TPL_CENTRO_PREDIO_TITULO'); ?></h2>
    <p class="bloco-frase"><?php echo Text::_('TPL_CENTRO_PREDIO_FRASE'); ?></p>
    <?php echo LayoutHelper::render('centro.contatos', ['unidades' => $unidades]); ?>
    <a class="btn btn-outline-primary mt-1" href="<?php echo Route::_('index.php?option=com_centro&view=contatos'); ?>">
        <?php echo Text::_('TPL_CENTRO_PREDIO_TODOS'); ?></a>
</section>
