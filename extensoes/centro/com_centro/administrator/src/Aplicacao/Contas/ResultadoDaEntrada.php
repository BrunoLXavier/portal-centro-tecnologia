<?php

declare(strict_types=1);

namespace Firjan\Component\Centro\Administrator\Aplicacao\Contas;

/** Como terminou a entrada pela Microsoft (RN-174, RN-175, RN-178) e, se entrou, com qual conta do site. */
final readonly class ResultadoDaEntrada
{
    private function __construct(public SituacaoDaEntrada $situacao, public int $conta = 0)
    {
    }

    public static function entrou(int $conta): self
    {
        return new self(SituacaoDaEntrada::Entrou, $conta);
    }

    public static function foraDaFirjan(): self
    {
        return new self(SituacaoDaEntrada::ForaDaFirjan);
    }

    public static function recusada(): self
    {
        return new self(SituacaoDaEntrada::Recusada);
    }
}
