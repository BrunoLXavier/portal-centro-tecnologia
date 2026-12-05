<?php

/**
 * Antes dos blocos (RF-67): "Textos da página" e, nos formulários que mandam aviso, "E-mails de aviso", um par
 * assunto e texto por e-mail (mockup dos textos, telas 1 e 4).
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

$daPagina = [];
$porEmail = [];
foreach ($this->configuracao->catalogo->textos as $texto) {
    if ($texto->email === null) {
        $daPagina[] = $texto;
    } else {
        $porEmail[$texto->email][] = $texto;
    }
}
$secao = function (string $titulo, array $textos): string {
    $this->textosDaSecao = $textos;

    return '<section class="card mb-4"><div class="card-header"><h2 class="h5 mb-0">'
        . $this->escape($titulo) . '</h2></div>' . $this->loadTemplate('textos') . '</section>';
};
?>
<?php if ($daPagina !== []) : ?>
    <?php echo $secao(Text::_('COM_CENTRO_FORMULARIOS_SECAO_TEXTOS'), $daPagina); ?>
<?php endif; ?>
<?php foreach ($porEmail as $email => $textos) : ?>
    <?php echo $secao(Text::sprintf(
        'COM_CENTRO_FORMULARIOS_SECAO_EMAIL',
        Text::_('COM_CENTRO_FORMULARIOS_EMAIL_' . strtoupper($email))
    ), $textos); ?>
<?php endforeach; ?>
