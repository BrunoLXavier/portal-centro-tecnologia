<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Modelos;

/** Converte o Word preenchido em PDF, num serviço à parte (RF-75, ADR 0011). */
interface ConversorDePdf
{
    /** RN-159: falso quando o conversor não responde; o resultado vale por um minuto. */
    public function disponivel(): bool;

    /**
     * @return string os bytes do PDF
     *
     * @throws ConversaoFalhou
     */
    public function converter(string $caminhoDocx): string;
}
