<?php

/**
 * "Acessos" do Pedir acesso (tela 3 do mockup da fase 3). As marcas das listas (RN-88) vão nos atributos data-*: o
 * script desmarca as irmãs de "Já tenho acesso" (RN-87) e abre a biossegurança (RN-89), de
 * default_biosseguranca.php.
 * O título do bloco vem antes do primeiro campo depois da contratação, como no mockup.
 */

declare(strict_types=1);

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
$desenho = $this->desenho;
$caixas = function (string $nome, string $rotulo, Lista $lista) use ($marcas, $erro, $marcadas, $definicao, $desenho) {
    $html = '<fieldset class="escolha" id="jform_' . $nome . '" data-grupo-acesso><legend>'
        . $desenho->rotulo($nome, $rotulo) . ($desenho->obrigatorio($nome, true) ? ' *' : '') . '</legend>';
    foreach ($this->listas[$lista->value] ?? [] as $opcao) {
        $id = (string) $opcao->id;
        $html .= '<label class="escolha__item"><input type="checkbox" name="jform[' . $nome . '][]" value="' . $id . '"'
            . ($marcas?->querDizerJaTemAcesso((int) $opcao->id) ? ' data-ja-tem' : '')
            . (in_array($id, $marcadas($nome), true) ? ' checked' : '') . '><span class="escolha__texto">'
            . $this->escape($opcao->nome) . $definicao($opcao) . '</span></label>';
    }

    return $html . $erro($nome) . '</fieldset>';
};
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
$titulo = function () use ($desenho): string {
    static $feito = false;
    $html = $feito ? '' : $desenho->cabecalhoDoBloco('acessos', Text::_('COM_CENTRO_SITE_ACESSO_ACESSOS'));
    $feito = true;

    return $html;
};
$contratacao = function () use ($desenho, $erro): string {
    $nome = 'contratacao_id';
    $html = '<div class="control-group"><label for="jform_contratacao_id">'
        . $desenho->rotulo($nome, 'COM_CENTRO_SITE_ACESSO_CONTRATACAO')
        . ($desenho->obrigatorio($nome, true) ? ' *' : '') . '</label><select class="form-select'
        . (isset($this->erros[$nome]) ? ' is-invalid' : '')
        . '" id="jform_contratacao_id" name="jform[contratacao_id]" '
        . $desenho->atributos($nome, 'required') . '><option value="">' . Text::_('COM_CENTRO_SELECIONE') . '</option>';
    foreach ($this->listas[Lista::TiposContratacao->value] ?? [] as $opcao) {
        $html .= '<option value="' . (int) $opcao->id . '"'
            . (($this->dados[$nome] ?? '') === (string) $opcao->id ? ' selected' : '') . '>'
            . $this->escape($opcao->nome) . '</option>';
    }

    return $html . '</select>' . $erro($nome) . '</div>';
};
$area = function () use ($desenho, $erro, $marcas, $escolhida, $definicao): string {
    $nome = 'area_restrita_id';
    $obrigatorio = $desenho->obrigatorio($nome, true);
    $html = '<fieldset class="escolha" id="jform_area_restrita_id"><legend>'
        . $desenho->rotulo($nome, 'COM_CENTRO_SITE_ACESSO_AREA_RESTRITA') . ($obrigatorio ? ' *' : '') . '</legend>';
    foreach ($this->listas[Lista::AreasRestritas->value] ?? [] as $opcao) {
        $html .= '<label class="escolha__item"><input type="radio" name="jform[area_restrita_id]"'
            . ($obrigatorio ? ' required' : '') . ' value="' . (int) $opcao->id . '"'
            . ($marcas?->pedeBiosseguranca((int) $opcao->id) ? ' data-pede-biosseguranca' : '')
            . ($escolhida === (string) $opcao->id ? ' checked' : '') . '><span class="escolha__texto">'
            . $this->escape($opcao->nome) . $definicao($opcao) . '</span></label>';
    }

    return $html . $erro($nome) . '</fieldset>';
};
?>
<?php echo $desenho->campos('acessos', [
    'contratacao_id' => $contratacao,
    'hub' => fn (): string => $titulo() . $caixas('hub', 'COM_CENTRO_SITE_ACESSO_HUB', Lista::AcessosHub),
    'comuns' => fn (): string => $titulo() . $caixas('comuns', 'COM_CENTRO_SITE_ACESSO_COMUNS', Lista::AcessosComuns),
    'area_restrita_id' => fn (): string => $titulo() . $area(),
]);
