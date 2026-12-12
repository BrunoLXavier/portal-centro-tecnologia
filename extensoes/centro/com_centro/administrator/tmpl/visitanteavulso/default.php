<?php

/**
 * RN-103 (tela 8 do mockup da fase 4): nome, dia e horário e ponto focal obrigatórios; empresa, e-mail, CPF e
 * primeira vez opcionais. Sem a chave da cifra, o campo do CPF não aparece (ADR 0007).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Helper\DadoPessoal;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Administrator\View\Visitanteavulso\HtmlView $this */

// PEN-004: nome, ponto focal e CPF saem cobertos na captura dos achados; o e-mail já sai pela regra automática.
$pessoais = ['nome', 'ponto_focal', 'cpf'];
$campo = function (string $nome, string $rotulo, string $tipo, bool $obrigatorio = false) use ($pessoais): string {
    $erro = $this->erros[$nome] ?? '';
    $id = 'avulso-' . $nome;

    return '<div class="mb-3"><label class="form-label" for="' . $id . '">' . Text::_($rotulo)
        . ($obrigatorio ? ' *' : '') . '</label><input type="' . $tipo . '" id="' . $id . '" name="jform[' . $nome
        . ']" class="form-control' . ($erro === '' ? '' : ' is-invalid') . '" value="'
        . $this->escape($this->dados[$nome] ?? '') . '"' . ($obrigatorio ? ' required' : '')
        . (in_array($nome, $pessoais, true) ? ' ' . DadoPessoal::ATRIBUTO : '') . '>'
        . ($erro === '' ? '' : '<div class="invalid-feedback">' . $this->escape($erro) . '</div>') . '</div>';
};
$primeira = $this->dados['primeira_vez'] ?? '';
$respostas = ['1' => 'COM_CENTRO_SIM', '0' => 'COM_CENTRO_NAO', '' => 'COM_CENTRO_VISITANTES_NAO_SEI'];
?>
<form action="<?php echo Route::_('index.php?option=com_centro&task=visitanteavulso.salvar'); ?>" method="post"
    class="col-lg-6">
    <?php echo $campo('nome', 'COM_CENTRO_VISITANTES_NOME', 'text', true); ?>
    <div class="d-flex gap-2">
        <?php echo $campo('dia', 'COM_CENTRO_VISITANTES_DIA', 'date', true)
            . $campo('hora', 'COM_CENTRO_VISITANTES_HORARIO', 'time', true); ?>
    </div>
    <?php echo $campo('ponto_focal', 'COM_CENTRO_VISITANTES_PONTO_FOCAL', 'text', true)
        . $campo('empresa', 'COM_CENTRO_VISITANTES_EMPRESA', 'text')
        . $campo('email', 'COM_CENTRO_VISITANTES_EMAIL', 'email'); ?>
    <?php if ($this->cpfDisponivel) : ?>
        <?php echo $campo('cpf', 'COM_CENTRO_ACESSO_CPF', 'text'); ?>
    <?php endif; ?>
    <fieldset class="mb-3">
        <legend class="form-label fs-6"><?php echo Text::_('COM_CENTRO_VISITANTES_PRIMEIRA_VEZ'); ?></legend>
        <?php foreach ($respostas as $valor => $rotulo) : ?>
            <label class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="jform[primeira_vez]" value="<?php echo $valor; ?>"
                    <?php echo $primeira === (string) $valor ? 'checked' : ''; ?>>
                <?php echo Text::_($rotulo); ?></label>
        <?php endforeach; ?>
    </fieldset>
    <button type="submit" class="btn btn-primary"><?php echo Text::_('COM_CENTRO_VISITANTES_AVULSO_SALVAR'); ?></button>
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
