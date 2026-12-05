<?php

/**
 * Viagens (tela 6 do mockup da fase 5, Forms 4933e): o viajante, que para quem entrou vem de "Dados para viagem",
 * mascarado (RN-113); seguro, ida e volta, bagagem, locação, hotel, motivo, reembolso pelo DN, anuência e contábil.
 */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('viagens');
// RN-113: o que a conta já tem aparece mascarado e não se digita; o que falta, a pessoa preenche aqui.
$doViajante = fn (string $nome, string $rotulo, string $extra = 'maxlength="30"'): string
    => isset($this->viajante[$nome])
        ? '<div class="control-group"><span class="form-label d-block">' . Text::_($rotulo) . '</span>'
            . $this->escape($this->viajante[$nome]) . '</div>'
        : $campos->texto($nome, $rotulo, true, $extra . ' autocomplete="off"');
$meios = [
    'aeroporto' => 'COM_CENTRO_ADM_MEIO_AEROPORTO',
    'rodoviario' => 'COM_CENTRO_ADM_MEIO_RODOVIARIO',
    'outro' => 'COM_CENTRO_ADM_MEIO_OUTRO',
];
if ($this->viajante !== []) {
    echo '<p class="form-text">' . Text::_('COM_CENTRO_ADM_VIAJANTE_DA_CONTA') . ' <a href="'
        . Route::_('index.php?option=com_users&view=profile') . '">' . Text::_('COM_CENTRO_ADM_CORRIGIR_CONTA')
        . '</a></p>';
}
echo $doViajante('nascimento', 'COM_CENTRO_ADM_NASCIMENTO', 'type="date"')
    . $doViajante('rg', 'COM_CENTRO_ADM_RG')
    . $doViajante('cpf', 'COM_CENTRO_ADM_CPF', 'inputmode="numeric" maxlength="14"')
    . $campos->escolha('adiantamento', 'COM_CENTRO_ADM_ADIANTAMENTO', [
        '1' => 'COM_CENTRO_PEDIDO_SIM',
        '0' => 'COM_CENTRO_PEDIDO_NAO',
    ], false)
    . $campos->revela('adiantamento', '1', $campos->anexo(
        new CampoDeAnexo('formulario_adiantamento', 1, false),
        'COM_CENTRO_ADM_ANEXO_ADIANTAMENTO'
    ))
    . $campos->simOuNao('seguro_viagem', 'COM_CENTRO_ADM_SEGURO_VIAGEM')
    . $campos->revela(
        'seguro_viagem',
        '1',
        $doViajante('passaporte', 'COM_CENTRO_ADM_PASSAPORTE')
            . $doViajante('passaporte_validade', 'COM_CENTRO_ADM_PASSAPORTE_VALIDADE', 'type="date"')
            . $campos->texto('telefone_contato', 'COM_CENTRO_ADM_TELEFONE_CONTATO', true, 'type="tel" maxlength="30"')
            . $doViajante('endereco', 'COM_CENTRO_ADM_ENDERECO', 'maxlength="500"')
    );
echo '<h3>' . Text::_('COM_CENTRO_ADM_IDA') . '</h3>'
    . $campos->texto('data_ida', 'COM_CENTRO_ADM_DATA_IDA', true, 'type="date"')
    . $campos->escolha('meio_ida', 'COM_CENTRO_ADM_MEIO_IDA', $meios)
    . $campos->revela(
        'meio_ida',
        'aeroporto|rodoviario',
        $campos->texto('origem_ida', 'COM_CENTRO_ADM_ORIGEM_IDA')
            . $campos->texto('destino_ida', 'COM_CENTRO_ADM_DESTINO_IDA')
            . $campos->texto('horarios_ida', 'COM_CENTRO_ADM_HORARIOS_IDA')
    )
    . '<h3>' . Text::_('COM_CENTRO_ADM_VOLTA') . '</h3>'
    . $campos->texto('data_volta', 'COM_CENTRO_ADM_DATA_VOLTA', true, 'type="date"')
    . $campos->texto('horarios_volta', 'COM_CENTRO_ADM_HORARIOS_VOLTA')
    . $campos->simOuNao('manter_trajeto', 'COM_CENTRO_ADM_MANTER_TRAJETO')
    . $campos->revela(
        'manter_trajeto',
        '0',
        $campos->escolha('meio_volta', 'COM_CENTRO_ADM_MEIO_VOLTA', $meios)
            . $campos->texto('origem_volta', 'COM_CENTRO_ADM_ORIGEM_VOLTA')
            . $campos->texto('destino_volta', 'COM_CENTRO_ADM_DESTINO_VOLTA')
    );
echo '<h3>' . Text::_('COM_CENTRO_ADM_ESTADIA') . '</h3>'
    . $campos->simOuNao('bagagem', 'COM_CENTRO_ADM_BAGAGEM')
    . $campos->simOuNao('locacao', 'COM_CENTRO_ADM_LOCACAO')
    . $campos->revela(
        'locacao',
        '1',
        $doViajante('cnh', 'COM_CENTRO_ADM_CNH')
            . $campos->area('retirada_entrega', 'COM_CENTRO_ADM_RETIRADA_ENTREGA')
            . $campos->anexo(
                new CampoDeAnexo('locacao_documentos', 4),
                'COM_CENTRO_ADM_ANEXOS_LOCACAO',
                'COM_CENTRO_ADM_ANEXOS_LOCACAO_DICA'
            )
    )
    . $campos->area('hotel', 'COM_CENTRO_ADM_HOTEL')
    . $campos->area('motivo', 'COM_CENTRO_ADM_MOTIVO')
    . $campos->simOuNao('reembolsavel_dn', 'COM_CENTRO_ADM_REEMBOLSAVEL_DN')
    . $campos->revela('reembolsavel_dn', '1', $campos->anexo(
        new CampoDeAnexo('autorizacao_dn', 1),
        'COM_CENTRO_ADM_ANEXO_DN'
    ))
    . $campos->anexo(new CampoDeAnexo('anuencia_lider', 1), 'COM_CENTRO_ADM_ANEXO_ANUENCIA')
    . $campos->contabil(false);
