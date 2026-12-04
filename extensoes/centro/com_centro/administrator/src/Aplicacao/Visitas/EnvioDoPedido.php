<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Visitas;

/** De onde vem o envio (a chave do navegador, RN-23) e se a pessoa confirmou o envio com conflito (chamado 22). */
final readonly class EnvioDoPedido
{
    public function __construct(public string $chave, public bool $mesmoComConflito)
    {
    }
}
