<?php

/** RF-74, RN-153: a ficha do modelo e a tabela dos marcadores achados no Word; "Testar" gera o PDF de exemplo. */

declare(strict_types=1);

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Modelo\HtmlView $this */

$this->getDocument()->getWebAssetManager()->useScript('keepalive')->useScript('form.validate');
$modelo = $this->modelo;
$id = $modelo->id ?? 0;
$enviado = $this->enviado;
$valor = static fn (string $campo, string $padrao): string => (string) ($enviado[$campo] ?? $padrao);
$campoAtual = $valor('campo', $modelo === null ? '' : $modelo->formulario . '|' . $modelo->campo);
$simNao = static function (string $nome, string $atual, string $sim, string $nao): string {
    $opcoes = '';
    foreach (['1' => $sim, '0' => $nao] as $chave => $texto) {
        $opcoes .= '<option value="' . $chave . '"' . ($atual === (string) $chave ? ' selected' : '') . '>'
            . Text::_($texto) . '</option>';
    }

    return '<select class="form-select" id="jform_' . $nome . '" name="jform[' . $nome . ']">' . $opcoes . '</select>';
};
$acao = Route::_('index.php?option=com_centro&view=modelo&layout=edit&id=' . $id);
$baixar = Route::_('index.php?option=com_centro&task=modelo.baixar&id=' . $id . '&' . Session::getFormToken() . '=1');
?>
<form action="<?php echo $acao; ?>" method="post" name="adminForm" id="modelo-form" class="form-validate"
    enctype="multipart/form-data">
    <div class="card mb-3">
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="jform_nome"><?php echo Text::_('COM_CENTRO_MODELO_NOME'); ?> *</label>
                <input type="text" class="form-control required" id="jform_nome" name="jform[nome]" maxlength="150"
                    required value="<?php echo $this->escape($valor('nome', $modelo->nome ?? '')); ?>">
            </div>
            <div class="mb-3">
                <label class="form-label" for="jform_campo"><?php echo Text::_('COM_CENTRO_MODELO_CAMPO'); ?> *</label>
                <select class="form-select required" id="jform_campo" name="jform[campo]" required>
                    <option value=""><?php echo Text::_('COM_CENTRO_MODELO_CAMPO_ESCOLHA'); ?></option>
                    <?php foreach ($this->campos as $chave => $nome) : ?>
                        <option value="<?php echo $this->escape($chave); ?>"
                            <?php echo $chave === $campoAtual ? 'selected' : ''; ?>>
                            <?php echo $this->escape($nome); ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text"><?php echo Text::_('COM_CENTRO_MODELO_CAMPO_DICA'); ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="jform_word"><?php echo Text::_('COM_CENTRO_MODELO_WORD'); ?>
                    <?php echo $modelo === null ? ' *' : ''; ?></label>
                <?php if ($modelo !== null) : ?>
                    <p class="mb-1">
                        <a href="<?php echo $baixar; ?>"><?php echo Text::_('COM_CENTRO_MODELO_BAIXAR'); ?></a>
                        · <?php echo Text::_('COM_CENTRO_MODELO_TROCAR'); ?></p>
                <?php endif; ?>
                <input type="file" class="form-control" id="jform_word" name="jform[word]" accept=".docx"
                    <?php echo $modelo === null ? 'required' : ''; ?>>
                <div class="form-text"><?php echo Text::_('COM_CENTRO_MODELO_WORD_DICA'); ?></div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="jform_pede_assinatura">
                        <?php echo Text::_('COM_CENTRO_MODELO_PEDE_ASSINATURA'); ?></label>
                    <?php echo $simNao(
                        'pede_assinatura',
                        $valor('pede_assinatura', ($modelo->pedeAssinatura ?? false) ? '1' : '0'),
                        'COM_CENTRO_MODELO_ASSINATURA_SIM',
                        'COM_CENTRO_MODELO_ASSINATURA_NAO'
                    ); ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="jform_publicado">
                        <?php echo Text::_('COM_CENTRO_MODELO_PUBLICADO'); ?></label>
                    <?php echo $simNao(
                        'publicado',
                        $valor('publicado', ($modelo->publicado ?? false) ? '1' : '0'),
                        'COM_CENTRO_SIM',
                        'COM_CENTRO_NAO'
                    ); ?>
                    <div class="form-text"><?php echo Text::_('COM_CENTRO_MODELO_PUBLICADO_DICA'); ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php if ($modelo !== null) : ?>
        <h2 class="h4"><?php echo Text::_('COM_CENTRO_MODELO_MARCADORES_ACHADOS'); ?></h2>
        <?php if ($modelo->marcadores === []) : ?>
            <div class="alert alert-info"><?php echo Text::_('COM_CENTRO_MODELO_SEM_MARCADORES'); ?></div>
        <?php else : ?>
            <?php echo $this->loadTemplate('marcadores'); ?>
        <?php endif; ?>
    <?php endif; ?>
    <input type="hidden" name="jform[id]" value="<?php echo $id; ?>">
    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
<?php if ($modelo !== null) : ?>
    <?php // Fora da ficha: o "Testar" abre o PDF noutra aba e não mexe no task da barra de ferramentas. ?>
    <form method="post" target="_blank" class="mt-3"
        action="<?php echo Route::_('index.php?option=com_centro&task=modelo.testar&id=' . $id); ?>">
        <button type="submit" class="btn btn-secondary"><?php echo Text::_('COM_CENTRO_MODELO_TESTAR'); ?></button>
        <span class="form-text ms-2"><?php echo Text::_('COM_CENTRO_MODELO_TESTAR_DICA'); ?></span>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
<?php endif; ?>
