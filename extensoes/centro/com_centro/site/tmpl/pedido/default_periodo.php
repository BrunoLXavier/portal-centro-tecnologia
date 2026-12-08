<?php

/**
 * Bloco "Quando" de visita e evento (RN-184): Data, Começa e Termina com os horários da grade (RN-13) e "Termina em
 * outro dia", que abre a Data do fim. O controlador junta tudo em inicio_em e fim_em; os ocultos de mesmo nome
 * levam o período ao aviso do prazo e à ocupação das salas. Sem JavaScript, as listas mostram todos os horários.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Site\Helper\Formato;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Pedido\HtmlView $this */

$tela = $this->tela;
$desenho = $this->desenho;
$hora = function (string $nome, string $rotulo) use ($tela, $desenho): string {
    $escolhido = $tela->valor($nome);
    $opcoes = '<option value="">' . Text::_('COM_CENTRO_PEDIDO_ESCOLHA_HORA') . '</option>';
    foreach ($this->horarios as $horario) {
        $opcoes .= '<option value="' . $horario . '"' . ($horario === $escolhido ? ' selected' : '') . '>'
            . Formato::hora($horario) . '</option>';
    }

    return '<div class="col-6 col-sm-3 control-group"><label for="jform_' . $nome . '">'
        . $desenho->rotulo($nome, $rotulo) . ' *</label><select class="form-select required" id="jform_' . $nome
        . '" name="jform[' . $nome . ']" required data-hora>' . $opcoes . '</select>' . $tela->erro($nome) . '</div>';
};
$outroDia = $tela->valor('outro_dia') === '1';
$this->getDocument()->getWebAssetManager()->addInlineScript(<<<'JS'
// RN-184: Termina só oferece horários depois de Começa no mesmo dia; os ocultos inicio_em e fim_em acompanham.
document.addEventListener('DOMContentLoaded', () => {
    const campo = (nome) => document.getElementById(`jform_${nome}`);
    const [data, comeca, termina, outroDia, dataFim, inicio, fim] = ['data', 'hora_inicio', 'hora_fim', 'outro_dia',
        'data_fim', 'inicio_em', 'fim_em'].map(campo);
    if (!data || !comeca || !termina || !inicio || !fim) {
        return;
    }
    // A Data do fim é obrigatória só quando aparece; fechada, o revela a desliga e ela não vai no envio.
    const rotuloFim = document.querySelector('label[for="jform_data_fim"]');
    const marcarDataFim = (obrigatoria) => {
        if (!dataFim) {
            return;
        }
        dataFim.required = obrigatoria;
        dataFim.classList.toggle('required', obrigatoria);
        rotuloFim?.querySelector('.star')?.remove();
        if (obrigatoria) {
            rotuloFim?.insertAdjacentHTML('beforeend', '<span class="star" aria-hidden="true">&#160;*</span>');
        }
    };
    const atualizar = () => {
        const mesmoDia = !outroDia?.checked;
        marcarDataFim(!mesmoDia);
        [...termina.options].forEach((opcao) => {
            opcao.disabled = mesmoDia && opcao.value !== '' && comeca.value !== '' && opcao.value <= comeca.value;
        });
        if (termina.selectedOptions[0]?.disabled) {
            termina.value = '';
        }
        const novoInicio = data.value && comeca.value ? `${data.value} ${comeca.value}` : '';
        const diaDoFim = mesmoDia ? data.value : (dataFim?.value ?? '');
        const novoFim = diaDoFim && termina.value ? `${diaDoFim} ${termina.value}` : '';
        if (novoInicio !== inicio.value || novoFim !== fim.value) {
            inicio.value = novoInicio;
            fim.value = novoFim;
            [inicio, fim].forEach((oculto) => oculto.dispatchEvent(new Event('change')));
        }
    };
    [data, comeca, termina, outroDia, dataFim].forEach((elemento) => elemento?.addEventListener('change', atualizar));
    atualizar();
});
JS);
?>
<h2><?php echo $desenho->tituloDoBloco('quando', Text::_('COM_CENTRO_PEDIDO_QUANDO')); ?></h2>
<?php echo $desenho->introducaoDoBloco('quando'); ?><div class="row">
    <?php echo $desenho->campos('quando', [
        'data' => fn (): string => '<div class="col-sm-6">' . $tela->campo('data') . '</div>',
        'hora_inicio' => fn (): string => $hora('hora_inicio', 'COM_CENTRO_PEDIDO_COMECA'),
        'hora_fim' => fn (): string => $hora('hora_fim', 'COM_CENTRO_PEDIDO_TERMINA'),
        'outro_dia' => fn (): string => '<div class="col-12 escolha"><label class="escolha__item">'
            . '<input type="checkbox" name="jform[outro_dia]" id="jform_outro_dia" value="1"'
            . ($outroDia ? ' checked' : '') . '><span class="escolha__texto">'
            . $desenho->rotulo('outro_dia', 'COM_CENTRO_PEDIDO_OUTRO_DIA') . '</span></label></div>',
        'data_fim' => fn (): string => '<div class="col-sm-6 centro-pedido__revela" data-revela="outro_dia">'
            . $tela->campo('data_fim') . '</div>',
    ]); ?>
</div>
<?php
// Os ocultos com o período junto (aaaa-mm-dd hh:mm ou dd/mm/aaaa hh:mm), e os erros das regras do período (RN-13).
echo $tela->campo('inicio_em') . $tela->campo('fim_em');
?><p class="form-text mt-0"><?php echo Text::_('COM_CENTRO_PEDIDO_PERIODO_DICA'); ?></p>
