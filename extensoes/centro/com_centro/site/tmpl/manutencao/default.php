<?php

/**
 * "Pedir manutenção" (telas 2 e 3 do mockup da fase 2): o bloco Solicitante (RN-55), "O pedido" (RN-57) e
 * "Prioridade" (RN-58). "Por que é urgente?" abre só em Alta e Urgente, pelo script abaixo.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Aplicacao\Manutencao\PedidoDeManutencao;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\Prioridade;
use Firjan\Component\Centro\Administrator\Dominio\Manutencao\TipoDeServico;
use Firjan\Component\Centro\Site\Helper\BlocoSolicitante;
use Firjan\Component\Centro\Site\Helper\Escolha;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Manutencao\HtmlView $this */

$recursos = $this->getDocument()->getWebAssetManager()->useScript('form.validate');
$valor = fn (string $nome): string => $this->escape($this->dados[$nome] ?? '');
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$classe = fn (string $nome): string => 'form-control' . (isset($this->erros[$nome]) ? ' is-invalid' : '');
$opcoes = static fn (array $casos, string $prefixo, bool $comDica): array => array_map(
    static fn ($caso): array => [
        'valor' => $caso->value,
        'texto' => Text::_($prefixo . strtoupper($caso->value)),
        'definicao' => $comDica ? Text::_($prefixo . strtoupper($caso->value) . '_DICA') : null,
    ],
    $casos
);
$tipos = $opcoes(TipoDeServico::cases(), 'COM_CENTRO_SITE_MANUTENCAO_TIPO_', true);
$prioridades = $opcoes(Prioridade::cases(), 'COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE_', true);
$pedemJustificativa = array_values(array_map(
    static fn (Prioridade $prioridade): string => $prioridade->value,
    array_filter(Prioridade::cases(), static fn (Prioridade $prioridade): bool => $prioridade->pedeJustificativa())
));
$solicitante = new BlocoSolicitante($this->dados, $this->erros, 'nome', 'COM_CENTRO_SITE_MANUTENCAO_QUEM_VE');
$recursos->addInlineScript(<<<'JS'
// RN-58: "Por que é urgente?" só em Alta e Urgente; fechado, o campo não vai no envio.
document.addEventListener('DOMContentLoaded', () => {
    const bloco = document.querySelector('[data-justificativa]');
    const campos = [...document.querySelectorAll('[name="jform[prioridade]"]')];
    const pedem = JSON.parse(bloco.dataset.justificativa);
    const mostrar = () => {
        const escolhida = campos.find((campo) => campo.tagName === 'SELECT' || campo.checked)?.value ?? '';
        bloco.hidden = !pedem.includes(escolhida);
        bloco.querySelectorAll('textarea').forEach((campo) => { campo.disabled = bloco.hidden; });
    };
    campos.forEach((campo) => campo.addEventListener('change', mostrar));
    mostrar();
});
JS);
?>
<div class="centro-pedido centro-manutencao">
    <h1><?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_TITULO'); ?></h1>
    <p class="centro-pedido__prazo"><?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_PARA_QUE'); ?></p>
    <form action="<?php echo Route::_('index.php?option=com_centro&task=manutencao.enviar'); ?>" method="post"
        id="centro-manutencao" class="form-validate" novalidate>
        <?php echo $solicitante->html($this->unidades, $this->cargos, $recursos); ?>

        <h2><?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_O_PEDIDO'); ?></h2>
        <?php echo Escolha::campo(
            'tipo',
            Text::_('COM_CENTRO_SITE_MANUTENCAO_TIPO'),
            $tipos,
            $this->dados['tipo'] ?? '',
            '',
            $erro('tipo')
        ); ?>
        <div class="control-group">
            <label for="jform_descricao"><?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_DESCRICAO'); ?> *</label>
            <textarea class="<?php echo $classe('descricao'); ?>" id="jform_descricao" name="jform[descricao]"
                rows="4" maxlength="5000" required><?php echo $valor('descricao'); ?></textarea>
            <?php echo $erro('descricao'); ?>
        </div>
        <div class="control-group">
            <label for="jform_equipamento"><?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_EQUIPAMENTO'); ?></label>
            <input type="text" class="<?php echo $classe('equipamento'); ?>" id="jform_equipamento"
                name="jform[equipamento]" maxlength="255" value="<?php echo $valor('equipamento'); ?>"
                aria-describedby="equipamento-dica">
            <div class="form-text" id="equipamento-dica">
                <?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_EQUIPAMENTO_DICA'); ?></div>
            <?php echo $erro('equipamento'); ?>
        </div>

        <h2><?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_PRIORIDADE'); ?></h2>
        <?php echo Escolha::campo(
            'prioridade',
            Text::_('COM_CENTRO_SITE_MANUTENCAO_NIVEL'),
            $prioridades,
            $this->dados['prioridade'] ?? '',
            '',
            $erro('prioridade')
        ); ?>
        <div class="centro-pedido__revela"
            data-justificativa="<?php echo $this->escape((string) json_encode($pedemJustificativa)); ?>">
            <label for="jform_justificativa">
                <?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_JUSTIFICATIVA'); ?></label>
            <textarea class="<?php echo $classe('justificativa'); ?>" id="jform_justificativa"
                name="jform[justificativa]" rows="3" maxlength="5000"><?php echo $valor('justificativa'); ?></textarea>
            <div class="form-text"><?php echo Text::_('COM_CENTRO_SITE_MANUTENCAO_JUSTIFICATIVA_DICA'); ?></div>
            <?php echo $erro('justificativa'); ?>
        </div>

        <?php // Armadilha para robôs (RN-23): fora da tela, fora do Tab e fora do leitor de tela. ?>
        <div aria-hidden="true" style="position:absolute;left:-10000px;width:1px;height:1px;overflow:hidden">
            <label for="jform_site_web"><?php echo Text::_('COM_CENTRO_PEDIDO_ARMADILHA'); ?></label>
            <input type="text" name="jform[<?php echo PedidoDeManutencao::ARMADILHA; ?>]" id="jform_site_web"
                value="" tabindex="-1" autocomplete="off">
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary flex-fill validate">
                <?php echo Text::_('COM_CENTRO_PEDIDO_ENVIAR'); ?></button>
            <a class="btn btn-outline-primary" href="<?php echo Uri::root(); ?>">
                <?php echo Text::_('COM_CENTRO_PEDIDO_CANCELAR'); ?></a>
        </div>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
    <?php if ($this->emailSetor !== '') : ?>
        <p class="small mt-3">
            <?php echo $this->escape(Text::sprintf('COM_CENTRO_PEDIDO_PREFERE_EMAIL', $this->emailSetor)); ?></p>
    <?php endif; ?>
</div>
