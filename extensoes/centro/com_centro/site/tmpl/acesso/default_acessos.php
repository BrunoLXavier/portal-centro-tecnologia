<?php

/**
 * "Acessos" e "Biossegurança" do Pedir acesso (telas 3 e 4 do mockup da fase 3). As marcas das listas (RN-88) vão
 * nos atributos data-*: o script desmarca as irmãs de "Já tenho acesso" (RN-87) e abre a biossegurança (RN-89).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Acesso\RegraDoDeAcordo;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Lista;
use Firjan\Component\Centro\Administrator\Dominio\Listas\Opcao;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Acesso\HtmlView $this */

$marcas = $this->marcas;
$erro = fn (string $nome): string => isset($this->erros[$nome])
    ? '<div class="invalid-feedback d-block" id="erro-' . $nome . '">' . $this->escape($this->erros[$nome]) . '</div>'
    : '';
$marcadas = fn (string $nome): array => (array) ($this->dados[$nome] ?? []);
$escolhida = is_string($this->dados['area_restrita_id'] ?? null) ? $this->dados['area_restrita_id'] : '';
$definicao = fn (Opcao $opcao): string => $opcao->complemento === null ? ''
    : '<small class="escolha__definicao">' . $this->escape($opcao->complemento) . '</small>';
$caixas = function (string $nome, string $rotulo, Lista $lista) use ($marcas, $erro, $marcadas, $definicao): string {
    $html = '<fieldset class="escolha" id="jform_' . $nome . '" data-grupo-acesso><legend>' . Text::_($rotulo)
        . ' *</legend>';
    foreach ($this->listas[$lista->value] ?? [] as $opcao) {
        $id = (string) $opcao->id;
        $html .= '<label class="escolha__item"><input type="checkbox" name="jform[' . $nome . '][]" value="' . $id . '"'
            . ($marcas?->querDizerJaTemAcesso((int) $opcao->id) ? ' data-ja-tem' : '')
            . (in_array($id, $marcadas($nome), true) ? ' checked' : '') . '><span class="escolha__texto">'
            . $this->escape($opcao->nome) . $definicao($opcao) . '</span></label>';
    }

    return $html . $erro($nome) . '</fieldset>';
};
$aceitos = '.' . implode(',.', RegraDoDeAcordo::TIPOS) . ',' . implode(',', array_keys(RegraDoDeAcordo::TIPOS));
$treinamento = is_string($this->dados['treinamento'] ?? null) ? $this->dados['treinamento'] : '';
$escolhidaPede = $marcas?->pedeBiosseguranca((int) $escolhida) === true;
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
// RN-87: "Já tenho acesso" desmarca as irmãs, e uma irmã desmarca "Já tenho acesso".
// RN-89: a área restrita marcada "pede biossegurança" abre a seção; fechada, os campos não vão no envio.
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-grupo-acesso]').forEach((grupo) => {
        grupo.addEventListener('change', (evento) => {
            const marcada = evento.target;
            if (!marcada.checked) return;
            grupo.querySelectorAll('input[type=checkbox]').forEach((outra) => {
                if (outra !== marcada && (marcada.hasAttribute('data-ja-tem') || outra.hasAttribute('data-ja-tem'))) {
                    outra.checked = false;
                }
            });
        });
    });
    const bloco = document.querySelector('[data-biosseguranca]');
    const areas = [...document.querySelectorAll('[name="jform[area_restrita_id]"]')];
    const mostrar = () => {
        const marcada = areas.find((area) => area.checked);
        bloco.hidden = !(marcada && marcada.hasAttribute('data-pede-biosseguranca'));
        bloco.querySelectorAll('input').forEach((campo) => { campo.disabled = bloco.hidden; });
    };
    areas.forEach((area) => area.addEventListener('change', mostrar));
    mostrar();
});
JS);
?>
<div class="control-group">
    <label for="jform_contratacao_id"><?php echo Text::_('COM_CENTRO_SITE_ACESSO_CONTRATACAO'); ?> *</label>
    <select class="form-select<?php echo isset($this->erros['contratacao_id']) ? ' is-invalid' : ''; ?>"
        id="jform_contratacao_id" name="jform[contratacao_id]" required>
        <option value=""><?php echo Text::_('COM_CENTRO_SELECIONE'); ?></option>
        <?php foreach ($this->listas[Lista::TiposContratacao->value] ?? [] as $opcao) : ?>
            <option value="<?php echo (int) $opcao->id; ?>"<?php
                echo ($this->dados['contratacao_id'] ?? '') === (string) $opcao->id ? ' selected' : ''; ?>>
                <?php echo $this->escape($opcao->nome); ?></option>
        <?php endforeach; ?>
    </select>
    <?php echo $erro('contratacao_id'); ?>
</div>

<h2><?php echo Text::_('COM_CENTRO_SITE_ACESSO_ACESSOS'); ?></h2>
<?php echo $caixas('hub', 'COM_CENTRO_SITE_ACESSO_HUB', Lista::AcessosHub)
    . $caixas('comuns', 'COM_CENTRO_SITE_ACESSO_COMUNS', Lista::AcessosComuns); ?>
<fieldset class="escolha" id="jform_area_restrita_id">
    <legend><?php echo Text::_('COM_CENTRO_SITE_ACESSO_AREA_RESTRITA'); ?> *</legend>
    <?php foreach ($this->listas[Lista::AreasRestritas->value] ?? [] as $opcao) : ?>
        <label class="escolha__item"><input type="radio" name="jform[area_restrita_id]" required
            value="<?php echo (int) $opcao->id; ?>"<?php
            echo $marcas?->pedeBiosseguranca((int) $opcao->id) ? ' data-pede-biosseguranca' : '';
            echo $escolhida === (string) $opcao->id ? ' checked' : ''; ?>><span class="escolha__texto">
            <?php echo $this->escape($opcao->nome) . $definicao($opcao); ?></span></label>
    <?php endforeach; ?>
    <?php echo $erro('area_restrita_id'); ?>
</fieldset>

<div class="centro-pedido__revela" data-biosseguranca<?php echo $escolhidaPede ? '' : ' hidden'; ?>>
    <h2><?php echo Text::_('COM_CENTRO_SITE_ACESSO_BIOSSEGURANCA'); ?></h2>
    <p class="form-text"><?php echo Text::_('COM_CENTRO_SITE_ACESSO_BIOSSEGURANCA_DICA'); ?></p>
    <div class="control-group">
        <label for="jform_treinamento"><?php echo Text::_('COM_CENTRO_SITE_ACESSO_TREINAMENTO'); ?> *</label>
        <input type="date" class="form-control<?php echo isset($this->erros['treinamento']) ? ' is-invalid' : ''; ?>"
            id="jform_treinamento" name="jform[treinamento]" required
            value="<?php echo $this->escape($treinamento); ?>">
        <?php echo $erro('treinamento'); ?>
    </div>
    <div class="control-group">
        <label for="jform_de_acordo"><?php echo Text::_('COM_CENTRO_SITE_ACESSO_DE_ACORDO'); ?> *</label>
        <input class="form-control" type="file" id="jform_de_acordo" name="jform[de_acordo][]" multiple required
            accept="<?php echo $this->escape($aceitos); ?>" aria-describedby="de_acordo-dica">
        <div class="form-text" id="de_acordo-dica"><?php echo Text::_('COM_CENTRO_SITE_ACESSO_DE_ACORDO_DICA'); ?></div>
        <?php echo $erro('de_acordo'); ?>
    </div>
</div>
