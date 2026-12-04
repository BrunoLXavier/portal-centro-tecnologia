<?php

/** Bloco "Quem pede" de visita e evento (tela 1 do mockup dos formulários, RN-22, RN-24). */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$escolha = static fn (string $nome, string $rotulo, array $opcoes): string
    => Escolha::campo($nome, Text::_($rotulo), $opcoes, $tela->valor($nome), '', $tela->erro($nome));
$cargos = array_map(
    static fn ($cargo): array
        => ['valor' => (string) $cargo->id, 'texto' => $cargo->nome, 'definicao' => $cargo->complemento],
    $this->cargos
);
?>
<h2><?php echo Text::_('COM_CENTRO_PEDIDO_QUEM_PEDE'); ?></h2>
<?php echo $tela->campo('demandante') . $escolha('cargo_id', 'COM_CENTRO_PEDIDO_CARGO', $cargos)
    . $tela->campo('telefone') . $tela->campo('email'); ?>
<p class="small"><?php echo Text::_('COM_CENTRO_PEDIDO_DADOS_SO_ADMINISTRACAO'); ?></p>
<?php echo $escolha('unidade_id', 'COM_CENTRO_PEDIDO_UNIDADE', $this->unidades); ?>
