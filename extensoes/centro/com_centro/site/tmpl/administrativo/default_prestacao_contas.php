<?php

/** Prestação de contas (RN-107, Forms 81cea): adiantamento, FIN-007/016, comprovantes, autenticação e o contábil. */

declare(strict_types=1);

use Firjan\Component\Centro\Administrator\Dominio\Administrativo\CampoDeAnexo;

\defined('_JEXEC') or die;

/** @var \Firjan\Component\Centro\Site\View\Administrativo\HtmlView $this */

$campos = $this->campos->para('prestacao_contas');
echo $campos->ordem([
    'houve_adiantamento' => fn (): string => $campos->escolha(
        'houve_adiantamento',
        'COM_CENTRO_ADM_HOUVE_ADIANTAMENTO',
        ['1' => 'COM_CENTRO_PEDIDO_SIM', '0' => 'COM_CENTRO_PEDIDO_NAO'],
        false
    ),
    'fin007' => fn (): string
        => $campos->anexo(new CampoDeAnexo('fin007', 10, false), 'COM_CENTRO_ADM_ANEXOS_FIN007'),
    'comprovantes' => fn (): string => $campos->anexo(
        new CampoDeAnexo('comprovantes'),
        'COM_CENTRO_ADM_ANEXOS_COMPROVANTES',
        'COM_CENTRO_ADM_ANEXOS_COMPROVANTES_DICA'
    ),
    'autenticacao' => fn (): string
        => $campos->anexo(new CampoDeAnexo('autenticacao', 10, false), 'COM_CENTRO_ADM_ANEXOS_AUTENTICACAO'),
])
    . $campos->contabil(false);
