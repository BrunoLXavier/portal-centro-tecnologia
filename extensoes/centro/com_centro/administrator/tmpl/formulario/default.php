<?php

/**
 * Tela 2 do mockup da configuração (RF-63): os blocos na ordem efetiva. O primeiro e o último ficam parados
 * (RN-116); os do meio se arrastam pelo título, e os campos de cada bloco pela alça, só dentro do bloco.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Formularios\PosicaoDoBloco;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

foreach (
    [
        'PADRAO_TETO', 'CONTA_OK', 'CONTA_ACIMA', 'CONTA_OK_1', 'CONTA_ACIMA_1', 'LIMITE_CARACTERES', 'LIMITE_NUMERO',
        'LIMITE_ARQUIVOS', 'LIMITE_ARQUIVO', 'MARCADOR_DESCONHECIDO', 'SEM_LINK', 'TIRADO', 'BLOCO_DIALOGO',
        'PADRAO_DO_TITULO',
    ] as $texto
) {
    Text::script('COM_CENTRO_FORMULARIOS_' . $texto);
}
$this->getDocument()->getWebAssetManager()->useScript('core')
    ->registerAndUseScript('com_centro.formulario', 'com_centro/formulario.js', [], ['defer' => true], ['core'])
    ->registerAndUseScript(
        'com_centro.formulario-textos',
        'com_centro/formulario-textos.js',
        [],
        ['defer' => true],
        ['core']
    );
$porPosicao = ['primeiro' => [], 'livre' => [], 'ultimo' => []];
foreach ($this->configuracao->blocos() as [$bloco, $campos]) {
    $porPosicao[$bloco->posicao->value][] = [$bloco, $campos];
}
$vagas = $this->vagas(array_map(fn (array $grupo) => $this->indiceDoBloco($grupo[0]), $porPosicao['livre']));
$desenhar = function (array $grupo) use (&$vagas): string {
    [$this->bloco, $this->campos] = $grupo;
    $this->ordemDoBloco = $this->bloco->posicao === PosicaoDoBloco::Livre ? (int) array_shift($vagas) : 0;

    return $this->loadTemplate('bloco');
};
?>
<form action="<?php echo Route::_('index.php?option=com_centro&view=formulario'); ?>" method="post" name="adminForm"
    id="adminForm" class="centro-formulario">
    <?php if ($this->erros !== []) : ?>
        <div class="alert alert-danger" role="alert">
            <p><?php echo Text::_('COM_CENTRO_FORMULARIOS_NAO_GRAVADO'); ?></p>
            <ul class="mb-0">
                <?php foreach ($this->erros as $onde => $mensagem) : ?>
                    <li><?php echo $this->escape(($onde === '' ? '' : $onde . ': ') . $mensagem); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    <?php echo $this->loadTemplate('secoes'); ?>
    <?php echo implode('', array_map($desenhar, $porPosicao[PosicaoDoBloco::Primeiro->value])); ?>
    <div data-lista>
        <?php echo implode('', array_map($desenhar, $porPosicao[PosicaoDoBloco::Livre->value])); ?>
    </div>
    <?php echo implode('', array_map($desenhar, $porPosicao[PosicaoDoBloco::Ultimo->value])); ?>
    <p class="small text-body-secondary">
        <span class="badge text-bg-warning"><?php echo Text::_('COM_CENTRO_FORMULARIOS_MUDOU'); ?></span>
        <?php echo Text::_('COM_CENTRO_FORMULARIOS_LEGENDA'); ?>
    </p>
    <input type="hidden" name="formulario" value="<?php echo $this->escape($this->configuracao->catalogo->chave); ?>">
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php echo $this->loadTemplate('dialogo'); ?>
<?php echo $this->loadTemplate('dialogo_texto'); ?>
