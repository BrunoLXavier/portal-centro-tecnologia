<?php

/**
 * Bloco "Quando" de visita e evento (RN-199, altera RN-184): uma lista de dias, cada um com Data, Começa e Termina,
 * com os horários da grade (RN-13); "+ Adicionar dia" copia o modelo e "×" tira (o primeiro fica). O controlador
 * junta em dias_em, inicio_em e fim_em; os ocultos inicio_em e fim_em levam o começo e o fim ao aviso do prazo, e
 * data-dias-em leva cada dia à ocupação das salas (RN-200). Sem JavaScript, as listas mostram todos os horários.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$desenho = $this->desenho;
$dias = array_values(array_filter((array) $this->form->getValue('dias', null, []), 'is_array'));
$dias = $dias === [] ? [[]] : $dias;
$hoje = (new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');

$horas = function (string $nome, string $id, string $escolhido): string {
    $opcoes = '<option value="">' . Text::_('COM_CENTRO_PEDIDO_ESCOLHA_HORA') . '</option>';
    foreach ($this->horarios as $horario) {
        $opcoes .= '<option value="' . $horario . '"' . ($horario === $escolhido ? ' selected' : '') . '>'
            . Formato::hora($horario) . '</option>';
    }

    return '<select class="form-select" id="' . $id . '" name="' . $nome . '" required data-hora>' . $opcoes
        . '</select>';
};
// Um dia; $n é o número da linha ou __N__ no modelo.
$dia = function (string $n, array $valor) use ($horas, $desenho, $hoje): string {
    $nome = 'jform[dias][' . $n . ']';
    $id = 'jform_dias_' . $n;
    $numero = $n === '__N__' ? '' : (string) ((int) $n + 1);
    $tirar = Text::_('COM_CENTRO_PEDIDO_DIA_TIRA');

    return '<div class="centro-dias__linha" data-dia>'
        . '<span class="centro-dias__numero">' . Text::sprintf('COM_CENTRO_PEDIDO_DIA_N', '<b data-dia-numero>'
        . $numero . '</b>') . '</span>'
        . '<div class="centro-dias__data"><label for="' . $id . '_data">'
        . $desenho->rotulo('data', 'COM_CENTRO_PEDIDO_DATA') . ' *</label>'
        . '<input type="date" class="form-control" id="' . $id . '_data" name="' . $nome . '[data]" min="' . $hoje
        . '" required value="' . htmlspecialchars((string) ($valor['data'] ?? '')) . '" data-dia-data></div>'
        . '<div><label for="' . $id . '_inicio">' . $desenho->rotulo('hora_inicio', 'COM_CENTRO_PEDIDO_COMECA')
        . ' *</label>' . $horas($nome . '[hora_inicio]', $id . '_inicio', (string) ($valor['hora_inicio'] ?? ''))
        . '</div><div><label for="' . $id . '_fim">' . $desenho->rotulo('hora_fim', 'COM_CENTRO_PEDIDO_TERMINA')
        . ' *</label>' . $horas($nome . '[hora_fim]', $id . '_fim', (string) ($valor['hora_fim'] ?? '')) . '</div>'
        . '<button type="button" class="centro-dias__tira" data-dia-tira title="' . $tirar . '" aria-label="'
        . $tirar . '">×</button></div>';
};
$lista = function () use ($dias, $dia, $tela): string {
    $html = '<div class="centro-dias" data-dias data-proximo="' . count($dias) . '">';
    foreach ($dias as $n => $valor) {
        $html .= $dia((string) $n, $valor);
    }

    return $html . '</div><template data-dia-modelo>' . $dia('__N__', []) . '</template>'
        . '<button type="button" class="btn btn-outline-primary centro-dias__soma" data-dia-soma>'
        . Text::_('COM_CENTRO_PEDIDO_DIA_SOMA') . '</button>'
        . '<p class="form-text" data-dias-resumo data-um="' . htmlspecialchars(Text::_('COM_CENTRO_PEDIDO_DIAS_UM'))
        . '" data-varios="' . htmlspecialchars(Text::_('COM_CENTRO_PEDIDO_DIAS_VARIOS')) . '"></p>'
        . $tela->erro('dias');
};
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
// RN-199: Termina só oferece horários depois de Começa; os ocultos levam o começo, o fim e cada dia (RN-200).
document.addEventListener('DOMContentLoaded', () => {
    const lista = document.querySelector('[data-dias]');
    const modelo = document.querySelector('[data-dia-modelo]');
    const [inicio, fim, cadaDia] = ['jform_inicio_em', 'jform_fim_em', 'jform_dias_em']
        .map((id) => document.getElementById(id));
    if (!lista || !modelo || !inicio || !fim) return;
    let proximo = Number(lista.dataset.proximo || 1);
    const resumo = document.querySelector('[data-dias-resumo]');
    const brasil = (data) => data.split('-').reverse().join('/');
    const atualizar = () => {
        const linhas = [...lista.querySelectorAll('[data-dia]')];
        const lidos = [];
        linhas.forEach((linha, i) => {
            linha.querySelector('[data-dia-numero]').textContent = String(i + 1);
            const [data, comeca, termina] = ['[data-dia-data]', '[name$="[hora_inicio]"]', '[name$="[hora_fim]"]']
                .map((seletor) => linha.querySelector(seletor));
            [...termina.options].forEach((opcao) => {
                opcao.disabled = opcao.value !== '' && comeca.value !== '' && opcao.value <= comeca.value;
            });
            if (termina.selectedOptions[0]?.disabled) termina.value = '';
            if (data.value && comeca.value && termina.value) lidos.push([data.value, comeca.value, termina.value]);
        });
        lidos.sort((a, b) => (a[0] + a[1]).localeCompare(b[0] + b[1]));
        const novoInicio = lidos.length ? `${brasil(lidos[0][0])} ${lidos[0][1]}` : '';
        const ultimo = lidos[lidos.length - 1];
        const novoFim = ultimo ? `${brasil(ultimo[0])} ${ultimo[2]}` : '';
        const dias = lidos.map(([data, de, ate]) => `${data} ${de}|${data} ${ate}`).join(';');
        if (resumo) {
            resumo.textContent = linhas.length > 1
                ? resumo.dataset.varios.replace('%d', linhas.length) : resumo.dataset.um;
        }
        if (novoInicio !== inicio.value || novoFim !== fim.value || (cadaDia && dias !== cadaDia.value)) {
            inicio.value = novoInicio;
            fim.value = novoFim;
            if (cadaDia) cadaDia.value = dias;
            [inicio, fim].forEach((oculto) => oculto.dispatchEvent(new Event('change')));
        }
    };
    lista.addEventListener('change', atualizar);
    lista.addEventListener('click', (evento) => {
        const tira = evento.target.closest('[data-dia-tira]');
        if (!tira || lista.querySelectorAll('[data-dia]').length < 2) return;
        tira.closest('[data-dia]').remove();
        atualizar();
    });
    document.querySelector('[data-dia-soma]')?.addEventListener('click', () => {
        lista.insertAdjacentHTML('beforeend', modelo.innerHTML.replaceAll('__N__', String(proximo++)));
        atualizar();
    });
    atualizar();
});
JS);
?>
<h2><?php echo $desenho->tituloDoBloco('quando', Text::_('COM_CENTRO_PEDIDO_QUANDO')); ?></h2>
<?php echo $desenho->introducaoDoBloco('quando') . $desenho->campos('quando', ['data' => $lista]); ?>
<?php
// Os ocultos com o começo e o fim (dd/mm/aaaa hh:mm) e cada dia, para o prazo e a ocupação das salas (RN-13).
echo $tela->campo('inicio_em') . $tela->campo('fim_em');
?><input type="hidden" id="jform_dias_em" value=""><p class="form-text mt-0"><?php
    echo Text::_('COM_CENTRO_PEDIDO_PERIODO_DICA'); ?></p>
