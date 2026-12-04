<?php

/**
 * Na confirmação da visita e do evento (tela 3 do mockup da fase 4): o número do pedido e, para quem pediu sem
 * login, o código de correção dos visitantes (RN-100), que só aparece aqui.
 */

declare(strict_types=1);

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var array<string, mixed> $resumo */

$numero = (int) ($resumo['numero'] ?? 0);
$codigo = (string) ($resumo['codigo'] ?? '');
?>
<?php if ($numero > 0) : ?>
    <p class="fw-medium mt-3 mb-1"><?php echo Text::sprintf('COM_CENTRO_VISITANTES_NUMERO', $numero); ?></p>
<?php endif; ?>
<?php if ($codigo !== '') : ?>
    <div class="card card-body centro-codigo">
        <p class="mb-1"><?php echo Text::_('COM_CENTRO_VISITANTES_GUARDE_CODIGO'); ?></p>
        <p class="centro-codigo__valor"><?php echo htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8'); ?></p>
        <p class="small mb-0"><?php echo Text::sprintf('COM_CENTRO_VISITANTES_USE_CODIGO', $numero); ?></p>
    </div>
<?php endif; ?>
