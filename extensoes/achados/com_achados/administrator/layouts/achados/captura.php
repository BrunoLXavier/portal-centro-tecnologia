<?php

/** Captura com as marcações já desenhadas e a lista das marcações numeradas (telas 15 e 17). */

declare(strict_types=1);

use Blx\Component\Achados\Administrator\Dominio\TipoMarcacao;
use Blx\Component\Achados\Administrator\Extension\AchadosComponent;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var array{chamado: object, imagem: string} $displayData */

$chamado = $displayData['chamado'];
$listas = AchadosComponent::instancia()->listas();
$texto = static fn (string $valor): string => htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
?>
<?php if ($chamado->achado->imagem !== null) : ?>
    <a href="<?php echo $texto($displayData['imagem']); ?>" target="_blank">
        <img class="achados-captura img-fluid" src="<?php echo $texto($displayData['imagem']); ?>"
            alt="<?php echo Text::_('COM_ACHADOS_CAPTURA_ALT'); ?>"></a>
<?php else : ?>
    <p class="small"><?php echo Text::_('COM_ACHADOS_SEM_CAPTURA'); ?></p>
<?php endif; ?>
<ol class="achados-marcacoes list-unstyled mt-2">
    <?php foreach ($chamado->marcacoes as $marcacao) : ?>
        <?php $tipo = TipoMarcacao::from((string) $marcacao->tipo); ?>
        <?php if ($tipo->numerada()) : ?>
            <li><strong><?php echo (int) $marcacao->numero; ?></strong>
                <?php echo $texto($listas->nomeDoTipo($tipo) . '. ' . (string) $marcacao->comentario); ?></li>
        <?php endif; ?>
    <?php endforeach; ?>
</ol>
<?php if (trim((string) $chamado->achado->descricao) !== '') : ?>
    <p><?php echo nl2br($texto((string) $chamado->achado->descricao)); ?></p>
<?php endif; ?>
