<?php

/**
 * Bloco "Organizações" do Pedir visita (RN-201, altera RN-05 e RN-181): uma linha por organização, com a seleção com
 * busca (Choices.js, pelo fancy-select do Joomla), "Outra" no fim, que abre "Qual organização?", e "De onde vem?"
 * (nacional ou internacional). "+ Adicionar organização" copia o modelo; "×" tira a linha (a primeira fica).
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Listas\RespostaOutro;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$desenho = $this->desenho;
Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');
$this->getDocument()->getWebAssetManager()->usePreset('choicesjs')->useScript('webcomponent.field-fancy-select');
$opcoes = array_map(
    static fn ($organizacao): array => [(string) (int) $organizacao->id, (string) $organizacao->nome],
    $this->organizacoes
);
$opcoes[] = [RespostaOutro::VALOR, Text::_('COM_CENTRO_SITE_UNIDADE_OUTRA')];
$linhas = array_values(array_filter((array) $this->form->getValue('linhas_organizacoes', null, []), 'is_array'));
$linhas = $linhas === [] ? [[]] : $linhas;

// Uma linha; $n é o número da linha ou __N__ no modelo.
$linha = function (string $n, array $valor) use ($opcoes, $desenho): string {
    $nome = 'jform[linhas_organizacoes][' . $n . ']';
    $id = 'jform_linhas_organizacoes_' . $n;
    $escolhida = (string) ($valor['organizacao'] ?? '');
    $outra = $escolhida === RespostaOutro::VALOR;
    $procedencia = (string) ($valor['procedencia'] ?? '');
    $html = '<div class="centro-orgs__linha" data-org-linha><div class="centro-orgs__nome">'
        . '<label for="' . $id . '_organizacao">' . $desenho->rotulo('organizacoes', 'COM_CENTRO_PEDIDO_ORGANIZACOES')
        . ' *</label><joomla-field-fancy-select search-placeholder="' . Text::_('COM_CENTRO_ESCOLHA_BUSCA')
        . '"><select class="form-select" id="' . $id . '_organizacao" name="' . $nome . '[organizacao]" '
        . 'data-org-escolha><option value="">' . Text::_('COM_CENTRO_PEDIDO_ESCOLHA_ORGANIZACAO') . '</option>';
    foreach ($opcoes as [$opcao, $texto]) {
        $html .= '<option value="' . $opcao . '"' . ($opcao === $escolhida ? ' selected' : '') . '>'
            . htmlspecialchars($texto) . '</option>';
    }
    $html .= '</select></joomla-field-fancy-select><div class="centro-pedido__revela" data-org-outra'
        . ($outra ? '' : ' hidden') . '><label for="' . $id . '_texto">'
        . $desenho->rotulo('organizacoes_texto', 'COM_CENTRO_PEDIDO_ORGANIZACOES_TEXTO') . ' *</label>'
        . '<div class="form-text">' . $desenho->ajuda('organizacoes_texto', 'COM_CENTRO_PEDIDO_ORGANIZACOES_DICA')
        . '</div><input class="form-control" id="' . $id . '_texto" name="' . $nome . '[texto]" maxlength="150" '
        . 'value="' . htmlspecialchars((string) ($valor['texto'] ?? '')) . '"' . ($outra ? ' required' : ' disabled')
        . '></div></div><fieldset class="centro-orgs__procedencia"><legend>'
        . $desenho->texto('procedencia', 'COM_CENTRO_PEDIDO_PROCEDENCIA') . ' *</legend>';
    $procedencias = ['nacional' => 'COM_CENTRO_PEDIDO_NACIONAL', 'internacional' => 'COM_CENTRO_PEDIDO_INTERNACIONAL'];
    foreach ($procedencias as $v => $t) {
        $html .= '<label><input type="radio" name="' . $nome . '[procedencia]" value="' . $v . '" required'
            . ($procedencia === $v ? ' checked' : '') . '><span>' . Text::_($t) . '</span></label>';
    }

    $tirar = Text::_('COM_CENTRO_PEDIDO_ORGANIZACAO_TIRA');

    return $html . '</fieldset><button type="button" class="centro-orgs__tira" data-org-tira title="' . $tirar
        . '" aria-label="' . $tirar . '">×</button></div>';
};
$lista = function () use ($linhas, $linha, $tela): string {
    $html = '<div class="centro-orgs" data-orgs data-proxima="' . count($linhas) . '">';
    foreach ($linhas as $n => $valor) {
        $html .= $linha((string) $n, $valor);
    }

    return $html . '</div><template data-org-modelo>' . $linha('__N__', []) . '</template>'
        . '<button type="button" class="btn btn-outline-primary centro-orgs__soma" data-org-soma>'
        . Text::_('COM_CENTRO_PEDIDO_ORGANIZACAO_SOMA') . '</button>'
        . $tela->erro('organizacoes') . $tela->erro('organizacoes_texto') . $tela->erro('procedencia');
};
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
// RN-201: linhas de organizações; "Outra" abre o nome digitado só naquela linha.
document.addEventListener('DOMContentLoaded', () => {
    const lista = document.querySelector('[data-orgs]');
    const modelo = document.querySelector('[data-org-modelo]');
    if (!lista || !modelo) return;
    let proxima = Number(lista.dataset.proxima || 1);
    const outra = (linha) => {
        const aberta = linha.querySelector('[data-org-escolha]').value === 'outro';
        const caixa = linha.querySelector('[data-org-outra]');
        const texto = caixa.querySelector('input');
        caixa.hidden = !aberta;
        texto.disabled = !aberta;
        texto.required = aberta;
    };
    const avisar = () => lista.dispatchEvent(new Event('change', { bubbles: true }));
    lista.addEventListener('change', (evento) => {
        const linha = evento.target.closest('[data-org-linha]');
        if (linha && evento.target.matches('[data-org-escolha]')) outra(linha);
    });
    lista.addEventListener('click', (evento) => {
        const tira = evento.target.closest('[data-org-tira]');
        if (!tira || lista.querySelectorAll('[data-org-linha]').length < 2) return;
        tira.closest('[data-org-linha]').remove();
        avisar();
    });
    document.querySelector('[data-org-soma]').addEventListener('click', () => {
        lista.insertAdjacentHTML('beforeend', modelo.innerHTML.replaceAll('__N__', String(proxima++)));
        avisar();
    });
});
JS);
?>
        <h2><?php echo $desenho->tituloDoBloco('organizacoes', Text::_('COM_CENTRO_PEDIDO_ORGANIZACOES_BLOCO')); ?></h2>
        <?php echo $desenho->introducaoDoBloco('organizacoes') . $desenho->campos('organizacoes', [
            'organizacoes' => $lista,
        ]); ?>
