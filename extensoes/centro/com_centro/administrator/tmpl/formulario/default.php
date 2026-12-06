<?php

/**
 * Tela 2 do mockup da configuração (RF-63, RN-169): à esquerda, os textos e os blocos na ordem efetiva, com a busca;
 * à direita, um bloco por vez. Todos ficam no mesmo formulário, e Salvar grava tudo. O primeiro e o último bloco
 * ficam parados (RN-116); os do meio se arrastam na coluna, e os campos de cada bloco pela alça, só dentro do bloco.
 */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Formulario\HtmlView $this */

foreach (
    [
        'PADRAO_TETO', 'CONTA_OK', 'CONTA_ACIMA', 'CONTA_OK_1', 'CONTA_ACIMA_1', 'LIMITE_CARACTERES', 'LIMITE_NUMERO',
        'LIMITE_ARQUIVOS', 'LIMITE_ARQUIVO', 'MARCADOR_DESCONHECIDO', 'SEM_LINK', 'TIRADO', 'BLOCO_DIALOGO',
        'PADRAO_DO_TITULO', 'BUSCA_RESUMO', 'BUSCA_RESUMO_1', 'BUSCA_NADA', 'BUSCA_ACHADOS', 'BUSCA_ACHADOS_1',
        'MUDADOS',
    ] as $texto
) {
    Text::script('COM_CENTRO_FORMULARIOS_' . $texto);
}
$this->getDocument()->getWebAssetManager()->useScript('core')
    ->registerAndUseScript('com_centro.formulario', 'com_centro/formulario.js', [], ['defer' => true], ['core'])
    ->registerAndUseScript(
        'com_centro.formulario-busca',
        'com_centro/formulario-busca.js',
        [],
        ['defer' => true],
        ['core']
    )
    ->registerAndUseScript(
        'com_centro.formulario-textos',
        'com_centro/formulario-textos.js',
        [],
        ['defer' => true],
        ['core']
    );
$blocos = $this->blocosNaTela();
$desenhar = function (array $grupo): string {
    [$this->bloco, $this->campos, $this->ordemDoBloco] = $grupo;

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
    <div class="centro-indice">
        <?php echo $this->loadTemplate('coluna'); ?>
        <div>
            <p class="visually-hidden" aria-live="polite" data-busca-resumo></p>
            <?php echo $this->loadTemplate('secoes'); ?>
            <?php echo implode('', array_map($desenhar, $blocos)); ?>
            <p class="small text-body-secondary">
                <span class="badge text-bg-warning"><?php echo Text::_('COM_CENTRO_FORMULARIOS_MUDOU'); ?></span>
                <?php echo Text::_('COM_CENTRO_FORMULARIOS_LEGENDA'); ?>
            </p>
        </div>
    </div>
    <input type="hidden" name="formulario" value="<?php echo $this->escape($this->configuracao->catalogo->chave); ?>">
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php echo $this->loadTemplate('dialogo'); ?>
<?php echo $this->loadTemplate('dialogo_texto'); ?>
