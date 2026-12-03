<?php

/**
 * Bloco "Projetos da casa" (6.6): setor e nível como texto ("Siderurgia, TRL 7"), sem ícone. Só liberados:
 * a RegraDoCase já impede publicar sem liberação, e o bloco confere de novo (RN-41).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Extension\CentroComponent;
use Firjan\Component\Centro\Site\Helper\Blocos;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var list<object> $list */

$opcoes = CentroComponent::instancia()->repositorioDeOpcoes();
$cases = [];
foreach (array_values($list ?? []) as $artigo) {
    $campos = Blocos::campos($artigo);
    if (($campos['liberado-divulgacao'] ?? '0') === '1') {
        $setor = $opcoes->opcao((int) ($campos['setor'] ?? 0))?->nome;
        $cases[] = [$artigo->title, implode(', ', array_filter([$setor, $campos['nivel-trl'] ?? '']))];
    }
}
?>
<?php if ($cases !== []) : ?>
    <section class="bloco-cases">
        <h2><?php echo Text::_('TPL_CENTRO_CASES_TITULO'); ?></h2>
        <?php foreach ($cases as [$titulo, $meta]) : ?>
            <div class="card card-body mb-2">
                <div class="small"><?php echo htmlspecialchars($meta); ?></div>
                <div class="fw-medium"><?php echo htmlspecialchars((string) $titulo); ?></div>
            </div>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
